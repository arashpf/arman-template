<?php
namespace App\Services\Notifications;

use App\Models\NotificationLog;
use App\Models\NotificationPreference;
use App\Models\NotificationTemplate;
use App\Models\Setting;
use App\Models\User;
use App\Support\Notifications\GenericNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Unified notifications (v8): one send() for SMS / email / in-panel /
 * Web Push with shared templates, per-user opt-out, per-recipient rate
 * limiting and a masked delivery log.
 *
 * Templates resolve DB row (site, then global) -> built-in defaults.
 * Recipients are stored in the log only as sha256 + masked hint.
 * Everything degrades to a logged "skipped" instead of throwing, so
 * commerce flows can call the hub fire-and-forget.
 */
class NotificationHub
{
    public const CHANNELS = ['sms', 'email', 'panel', 'push'];

    /** Built-in templates: topic => channel => [subject, body]. */
    public static function defaults(): array
    {
        return [
            'shipment_status' => [
                'sms' => [null, '{{ customer_name }} عزیز، وضعیت مرسوله سفارش {{ order_number }}: {{ shipment_status }}. کد رهگیری: {{ tracking_code }}'],
                'email' => ['وضعیت ارسال سفارش {{ order_number }}', "سلام {{ customer_name }} عزیز،\nوضعیت مرسوله سفارش {{ order_number }}: {{ shipment_status }}\nکد رهگیری: {{ tracking_code }}\n{{ tracking_url }}"],
                'panel' => ['وضعیت ارسال سفارش {{ order_number }}', '{{ shipment_status }} — کد رهگیری {{ tracking_code }}'],
            ],
            'subscription_charge_failed' => [
                'sms' => [null, 'تمدید اشتراک «{{ plan_name }}» ناموفق بود. دسترسی شما تا {{ grace_ends_at }} ادامه دارد؛ لطفاً پرداخت را تکمیل کنید.'],
                'email' => ['تمدید اشتراک ناموفق بود', "تمدید اشتراک «{{ plan_name }}» ناموفق بود.\nدسترسی شما در دوره ارفاقی تا {{ grace_ends_at }} ادامه دارد؛ لطفاً پرداخت را تکمیل کنید."],
                'panel' => ['تمدید اشتراک ناموفق بود', 'اشتراک «{{ plan_name }}» تا {{ grace_ends_at }} در دوره ارفاقی است.'],
            ],
            'order_paid' => [
                'sms' => [null, 'سفارش {{ order_number }} پرداخت شد. {{ site_name }}'],
                'email' => ['سفارش {{ order_number }} پرداخت شد', "سلام {{ customer_name }} عزیز،\nپرداخت سفارش {{ order_number }} با موفقیت ثبت شد."],
                'panel' => ['سفارش پرداخت شد', 'سفارش {{ order_number }}'],
            ],
            'low_stock' => [
                'panel' => ['هشدار موجودی', 'موجودی «{{ product_title }}» به {{ stock }} رسید.'],
                'email' => ['هشدار موجودی', 'موجودی «{{ product_title }}» به {{ stock }} رسید (نقطه سفارش: {{ reorder_point }}).'],
            ],
        ];
    }

    public static function enabled(): bool
    {
        return (bool) config('arman.v8.notifications.enabled', true);
    }

    public static function smsProvider(): SmsProvider
    {
        return config('arman.v8.notifications.sms.provider') === 'http'
            ? new HttpSmsProvider() : new LogSmsProvider();
    }

    /**
     * Send one topic to a user across channels (opt-out + rate limits
     * applied per channel). Returns per-channel status.
     * @return array<string,string> channel => status
     */
    public static function sendToUser(
        User $user, string $topic, array $variables = [],
        array $channels = ['email', 'panel'], ?int $siteId = null, ?string $url = null,
    ): array {
        $results = [];
        foreach (array_intersect($channels, self::CHANNELS) as $channel) {
            $recipient = match ($channel) {
                'sms' => $user->phone,
                'email' => $user->email,
                default => (string) $user->id,
            };
            $results[$channel] = self::send($channel, (string) ($recipient ?? ''), $topic,
                $variables, $user, $siteId, $url);
        }
        return $results;
    }

    /**
     * Send on one channel to a raw recipient (phone/email) or a user
     * (panel/push). Returns the log status; never throws.
     */
    public static function send(
        string $channel, string $recipient, string $topic, array $variables = [],
        ?User $user = null, ?int $siteId = null, ?string $url = null,
    ): string {
        if (!self::enabled() || !in_array($channel, self::CHANNELS, true)) {
            return self::log($channel, $recipient, $topic, 'skipped', $user, $siteId, 'اعلان یکپارچه خاموش است');
        }
        if ($user && !self::userWants($user, $channel, $topic)) {
            return self::log($channel, $recipient, $topic, 'opted_out', $user, $siteId);
        }
        if (!self::withinRateLimit($channel, $recipient)) {
            return self::log($channel, $recipient, $topic, 'rate_limited', $user, $siteId);
        }
        $variables += ['site_name' => (string) (Setting::get('site_name', 'آرمان'))];
        [$subject, $body] = self::render($topic, $channel, $variables, $siteId);
        if (trim($body) === '') {
            return self::log($channel, $recipient, $topic, 'skipped', $user, $siteId, 'قالب یافت نشد');
        }
        try {
            return match ($channel) {
                'sms' => self::sendSms($recipient, $body, $topic, $user, $siteId),
                'email' => self::sendEmail($recipient, $subject, $body, $topic, $user, $siteId, $url),
                'panel' => self::sendPanel($subject, $body, $topic, $user, $siteId, $url),
                'push' => self::sendPush($subject, $body, $topic, $user, $siteId, $url),
            };
        } catch (Throwable $e) {
            return self::log($channel, $recipient, $topic, 'failed', $user, $siteId,
                mb_substr($e->getMessage(), 0, 500));
        }
    }

    /** Opt-out check: topic-specific row wins over the '*' row. */
    public static function userWants(User $user, string $channel, string $topic): bool
    {
        if (!Schema::hasTable('notification_preferences')) return true;
        $rows = NotificationPreference::where('user_id', $user->id)
            ->where('channel', $channel)->whereIn('topic', [$topic, '*'])->get();
        $specific = $rows->firstWhere('topic', $topic);
        $row = $specific ?? $rows->firstWhere('topic', '*');
        return $row === null || (bool) $row->enabled;
    }

    public static function setPreference(User $user, string $channel, string $topic, bool $enabled): void
    {
        if (!Schema::hasTable('notification_preferences')) return;
        NotificationPreference::updateOrCreate(
            ['user_id' => $user->id, 'channel' => $channel, 'topic' => $topic],
            ['enabled' => $enabled]);
    }

    /** Render a template: DB (site -> global) -> built-in default. */
    public static function render(string $topic, string $channel, array $variables, ?int $siteId = null): array
    {
        $subject = null;
        $body = '';
        try {
            if (Schema::hasTable('notification_templates')) {
                $template = NotificationTemplate::withoutGlobalScopes()->active()
                    ->where('key', $topic)->where('channel', $channel)
                    ->where(fn ($q) => $siteId
                        ? $q->where('site_id', $siteId)->orWhereNull('site_id')
                        : $q->whereNull('site_id'))
                    ->orderByRaw('site_id is null')->first();
                if ($template) {
                    $subject = $template->subject;
                    $body = (string) $template->body;
                }
            }
        } catch (Throwable) {
        }
        if ($body === '') {
            [$subject, $body] = self::defaults()[$topic][$channel]
                ?? [null, (string) ($variables['message'] ?? '')];
        }
        $substitute = fn (?string $text, bool $isSubject = false): string =>
            (string) preg_replace_callback('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/',
                function (array $m) use ($variables, $isSubject): string {
                    $value = $variables[$m[1]] ?? '';
                    $value = is_scalar($value) ? (string) $value : '';
                    return $isSubject ? trim(str_replace(["\r", "\n"], ' ', strip_tags($value))) : $value;
                }, (string) $text);
        return [$substitute($subject ?: $topic, true), $substitute($body)];
    }

    public static function maskRecipient(string $recipient): string
    {
        $recipient = trim($recipient);
        if (str_contains($recipient, '@')) {
            [$name, $domain] = explode('@', $recipient, 2);
            return mb_substr($name, 0, 2).'***@'.$domain;
        }
        $digits = preg_replace('/\D/', '', $recipient);
        if (strlen((string) $digits) >= 7) {
            return substr($digits, 0, 4).'***'.substr($digits, -4);
        }
        return $recipient === '' ? '' : mb_substr($recipient, 0, 2).'***';
    }

    private static function sendSms(string $phone, string $body, string $topic, ?User $user, ?int $siteId): string
    {
        if (!config('arman.v8.notifications.sms.enabled', false)) {
            return self::log('sms', $phone, $topic, 'skipped', $user, $siteId, 'پیامک خاموش است');
        }
        if (trim($phone) === '') {
            return self::log('sms', $phone, $topic, 'skipped', $user, $siteId, 'شماره موبایل ثبت نشده است');
        }
        $provider = self::smsProvider();
        $result = $provider->send($phone, $body);
        return self::log('sms', $phone, $topic, $result['ok'] ? 'sent' : 'failed',
            $user, $siteId, $result['error'] ?? null, $provider->key(),
            ['reference' => $result['reference'] ?? null]);
    }

    private static function sendEmail(string $email, string $subject, string $body, string $topic, ?User $user, ?int $siteId, ?string $url): string
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return self::log('email', $email, $topic, 'skipped', $user, $siteId, 'ایمیل معتبر ثبت نشده است');
        }
        $notification = new GenericNotification($topic, $subject, $body, ['mail'], $url, $siteId);
        if ($user && $user->email === $email) $user->notify($notification);
        else Notification::route('mail', $email)->notify($notification);
        return self::log('email', $email, $topic, 'sent', $user, $siteId, null, 'mail');
    }

    private static function sendPanel(string $subject, string $body, string $topic, ?User $user, ?int $siteId, ?string $url): string
    {
        if (!$user || !Schema::hasTable('notifications')) {
            return self::log('panel', (string) ($user?->id ?? ''), $topic, 'skipped', $user, $siteId, 'کاربر پنل مشخص نیست');
        }
        $user->notify(new GenericNotification($topic, $subject, $body, ['database'], $url, $siteId));
        return self::log('panel', (string) $user->id, $topic, 'sent', $user, $siteId, null, 'database');
    }

    private static function sendPush(string $subject, string $body, string $topic, ?User $user, ?int $siteId, ?string $url): string
    {
        if (!$user) {
            return self::log('push', '', $topic, 'skipped', null, $siteId, 'کاربر مشخص نیست');
        }
        $result = WebPushService::sendToUser($user, $subject, $body, $url);
        return self::log('push', (string) $user->id, $topic,
            $result['ok'] ? 'sent' : 'skipped', $user, $siteId,
            $result['error'] ?? null, 'webpush', ['subscriptions' => $result['subscriptions'] ?? 0]);
    }

    private static function withinRateLimit(string $channel, string $recipient): bool
    {
        $limit = (int) config('arman.v8.notifications.rate_limit_per_hour', 20);
        if ($limit <= 0 || $recipient === '') return true;
        try {
            $key = 'arman.v8.notif.rate.'.$channel.'.'.hash('sha256', $recipient);
            $count = (int) Cache::get($key, 0);
            if ($count >= $limit) return false;
            Cache::put($key, $count + 1, 3600);
            return true;
        } catch (Throwable) {
            return true; // Cache failure must not block notifications.
        }
    }

    private static function log(
        string $channel, string $recipient, string $topic, string $status,
        ?User $user, ?int $siteId, ?string $error = null, ?string $provider = null,
        array $meta = [],
    ): string {
        try {
            if (Schema::hasTable('notification_logs')) {
                NotificationLog::create([
                    'site_id' => $siteId,
                    'user_id' => $user?->id,
                    'channel' => $channel,
                    'topic' => $topic,
                    'recipient_hash' => $recipient !== '' ? hash('sha256', $recipient) : null,
                    'recipient_hint' => self::maskRecipient($recipient),
                    'status' => $status,
                    'provider' => $provider,
                    'error' => $error ? mb_substr($error, 0, 500) : null,
                    'meta' => $meta ?: null,
                ]);
            }
        } catch (Throwable) {
        }
        return $status;
    }
}
