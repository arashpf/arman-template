<?php
namespace App\Services;

use App\Mail\CampaignMail;
use App\Models\AbandonedCart;
use App\Models\AutomationLog;
use App\Models\AutomationRule;
use App\Models\BookingRequest;
use App\Models\CalendarBooking;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Ready-made CRM automations with a deliberately small, safe action set:
 * create a follow-up task, send a templated email, tag a lead, or fire the
 * existing signed webhooks. No arbitrary code/HTTP from rule config.
 *
 * Events: lead.created (fired by LeadService), order.paid (call dispatch()
 * from OrderService next to the webhook), cart.abandoned + booking.upcoming
 * (time-based; runDueScans() from the arman:growth-automations command).
 * Every run — success, failure or skip — is written to automation_logs, and
 * time-based subjects are de-duplicated through those logs.
 */
class AutomationRunner
{
    /** Run all active rules for an event. Returns number of rules executed. */
    public static function dispatch(string $event, Model|array $subject, ?int $siteId = null): int
    {
        if (!Schema::hasTable('automation_rules')) return 0;
        $context = self::context($event, $subject);
        $siteId ??= $context['site_id'] ?? null;
        $ran = 0;

        $rules = AutomationRule::withoutGlobalScopes()
            ->where('event', $event)->where('is_active', true)
            ->when($siteId, fn ($q) => $q->where(fn ($w) => $w->where('site_id', $siteId)->orWhereNull('site_id')))
            ->get();

        foreach ($rules as $rule) {
            if (!self::conditionsMatch($rule, $context)) {
                self::log($rule, $event, 'skipped', $context, 'شرایط قاعده برقرار نبود');
                continue;
            }
            try {
                $message = self::execute($rule, $event, $context);
                self::log($rule, $event, 'success', $context, $message);
                $rule->increment('run_count');
                $rule->update(['last_run_at' => now()]);
                $ran++;
            } catch (Throwable $e) {
                self::log($rule, $event, 'failed', $context, mb_substr($e->getMessage(), 0, 500));
            }
        }
        return $ran;
    }

    /**
     * Time-based triggers: abandoned carts idle for a while and bookings
     * coming up in the next day. Safe to run repeatedly (log de-dupe).
     *
     * @return array{cart_abandoned:int, booking_upcoming:int}
     */
    public static function runDueScans(): array
    {
        $counts = ['cart_abandoned' => 0, 'booking_upcoming' => 0];
        if (!Schema::hasTable('automation_rules')) return $counts;
        if (!AutomationRule::where('is_active', true)->exists()) return $counts;

        if (Schema::hasTable('abandoned_carts')) {
            AbandonedCart::withoutGlobalScopes()
                ->whereNull('recovered_at')
                ->whereNotNull('email')->where('email', '!=', '')
                ->where('last_activity_at', '<=', now()->subHours(2))
                ->where('created_at', '>=', now()->subDays(14))
                ->chunkById(100, function ($carts) use (&$counts): void {
                    foreach ($carts as $cart) {
                        if (self::alreadyLogged('cart.abandoned', 'abandoned_carts', $cart->id, 7)) continue;
                        $counts['cart_abandoned'] += self::dispatch('cart.abandoned', $cart, $cart->site_id) > 0 ? 1 : 0;
                    }
                });
        }

        if (Schema::hasTable('calendar_bookings')) {
            CalendarBooking::withoutGlobalScopes()
                ->whereIn('status', ['pending', 'confirmed'])
                ->whereDate('date', '>=', now()->toDateString())
                ->whereDate('date', '<=', now()->addDay()->toDateString())
                ->chunkById(100, function ($bookings) use (&$counts): void {
                    foreach ($bookings as $booking) {
                        if (self::alreadyLogged('booking.upcoming', 'calendar_bookings', $booking->id, 3)) continue;
                        $counts['booking_upcoming'] += self::dispatch('booking.upcoming', $booking, $booking->site_id) > 0 ? 1 : 0;
                    }
                });
        }
        if (Schema::hasTable('booking_requests')) {
            BookingRequest::withoutGlobalScopes()
                ->whereIn('status', ['new', 'confirmed'])
                ->whereDate('preferred_date', '>=', now()->toDateString())
                ->whereDate('preferred_date', '<=', now()->addDay()->toDateString())
                ->chunkById(100, function ($requests) use (&$counts): void {
                    foreach ($requests as $request) {
                        if (self::alreadyLogged('booking.upcoming', 'booking_requests', $request->id, 3)) continue;
                        $counts['booking_upcoming'] += self::dispatch('booking.upcoming', $request, $request->site_id) > 0 ? 1 : 0;
                    }
                });
        }
        return $counts;
    }

    // ---------------------------------------------------------------- actions

    private static function execute(AutomationRule $rule, string $event, array $context): string
    {
        $config = (array) $rule->action_config;
        return match ($rule->action) {
            'create_task' => self::createTask($config, $context),
            'send_email' => self::sendEmail($config, $context),
            'tag_lead' => self::tagLead($config, $context),
            'webhook' => self::webhook($event, $context),
            default => throw new \InvalidArgumentException('اکشن ناشناخته: '.$rule->action),
        };
    }

    private static function createTask(array $config, array $context): string
    {
        $lead = self::resolveLead($context);
        $dueDays = max(0, min(90, (int) ($config['due_in_days'] ?? 1)));
        $task = LeadTask::create([
            'site_id' => $context['site_id'] ?? null,
            'lead_id' => $lead?->id,
            'assigned_to' => $config['assigned_to'] ?? $lead?->assigned_to,
            'title' => mb_substr(self::fill((string) ($config['title'] ?? 'پیگیری: {{ name }}'), $context), 0, 190),
            'description' => isset($config['description'])
                ? self::fill((string) $config['description'], $context) : null,
            'type' => in_array($config['type'] ?? '', array_keys(LeadTask::TYPES), true) ? $config['type'] : 'follow_up',
            'priority' => in_array($config['priority'] ?? '', array_keys(LeadTask::PRIORITIES), true) ? $config['priority'] : 'normal',
            'due_at' => now()->addDays($dueDays),
            'remind_at' => now()->addDays($dueDays)->subHours(2),
        ]);
        return 'وظیفه #'.$task->id.' ساخته شد';
    }

    private static function sendEmail(array $config, array $context): string
    {
        $email = strtolower(trim((string) ($context['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('ایمیل گیرنده در رویداد نیست؛ ایمیل ارسال نشد');
        }
        if (!CampaignService::mailConfigured()) {
            throw new \RuntimeException('ایمیل کانفیگ نشده است؛ ارسال انجام نشد');
        }
        $subscriber = NewsletterSubscriber::where('email', $email)->first();
        if ($subscriber?->unsubscribed_at) {
            throw new \RuntimeException('گیرنده لغو اشتراک کرده است؛ ارسال انجام نشد');
        }
        $siteName = (string) (Setting::get('site_name') ?: config('app.name'));
        $vars = $context + ['site_name' => $siteName];
        $unsubscribe = ($subscriber && Route::has('newsletter.unsubscribe'))
            ? route('newsletter.unsubscribe', $subscriber->token) : null;
        Mail::to($email)->send(new CampaignMail(
            EmailTemplateRenderer::substitute((string) ($config['subject'] ?? 'پیام از {{ site_name }}'), $vars, subject: true),
            html_entity_decode(EmailTemplateRenderer::substitute((string) ($config['body'] ?? ''), $vars), ENT_QUOTES, 'UTF-8'),
            $unsubscribe,
            $siteName,
        ));
        return 'ایمیل به '.$email.' ارسال شد';
    }

    private static function tagLead(array $config, array $context): string
    {
        $tag = mb_substr(trim((string) ($config['tag'] ?? '')), 0, 60);
        if ($tag === '') throw new \RuntimeException('برچسب در تنظیم قاعده خالی است');
        $lead = self::resolveLead($context, createIfMissing: true);
        if (!$lead) throw new \RuntimeException('لیدی برای برچسب‌زدن پیدا نشد');
        $tags = array_values(array_unique([...(array) $lead->tags, $tag]));
        $lead->update(['tags' => $tags]);
        return 'برچسب «'.$tag.'» روی لید #'.$lead->id.' نشست';
    }

    private static function webhook(string $event, array $context): string
    {
        // Existing signed webhooks only; subscribers opt in with '*' or the
        // automation event name. Payload carries ids/contact basics, no notes.
        $count = WebhookDispatcher::dispatch('automation.'.$event, [
            'automation_event' => $event,
            'subject_type' => $context['subject_type'] ?? null,
            'subject_id' => $context['subject_id'] ?? null,
            'name' => $context['name'] ?? null,
            'email' => $context['email'] ?? null,
            'phone' => $context['phone'] ?? null,
            'total' => $context['total'] ?? null,
        ], $context['site_id'] ?? null);
        return $count.' وب‌هوک در صف قرار گرفت';
    }

    // ---------------------------------------------------------------- helpers

    private static function resolveLead(array $context, bool $createIfMissing = false): ?Lead
    {
        if (!empty($context['lead_id'])) {
            $lead = Lead::withoutGlobalScopes()->find($context['lead_id']);
            if ($lead) return $lead;
        }
        $email = strtolower(trim((string) ($context['email'] ?? '')));
        $phone = trim((string) ($context['phone'] ?? ''));
        if ($email !== '' || $phone !== '') {
            $lead = Lead::withoutGlobalScopes()
                ->where(fn ($q) => $q
                    ->when($email !== '', fn ($w) => $w->orWhere('email', $email))
                    ->when($phone !== '', fn ($w) => $w->orWhere('phone', $phone)))
                ->latest('id')->first();
            if ($lead) return $lead;
        }
        if ($createIfMissing && ($email !== '' || $phone !== '')) {
            return LeadService::capture([
                'source' => 'manual', 'type' => 'customer',
                'name' => $context['name'] ?? null, 'email' => $email ?: null,
                'phone' => $phone ?: null, 'site_id' => $context['site_id'] ?? null,
                'dispatch_webhook' => false, 'dispatch_automation' => false,
            ]);
        }
        return null;
    }

    private static function conditionsMatch(AutomationRule $rule, array $context): bool
    {
        $conditions = (array) $rule->conditions;
        foreach (['source', 'type', 'status'] as $key) {
            if (!empty($conditions[$key]) && ($context[$key] ?? null) !== $conditions[$key]) return false;
        }
        if (!empty($conditions['tag']) && !in_array($conditions['tag'], (array) ($context['tags'] ?? []), true)) return false;
        if (isset($conditions['min_total']) && (int) ($context['total'] ?? 0) < (int) $conditions['min_total']) return false;
        return true;
    }

    /** Normalise any supported subject into template variables. */
    public static function context(string $event, Model|array $subject): array
    {
        if (is_array($subject)) return $subject + ['event' => $event];
        $base = [
            'event' => $event,
            'subject_type' => $subject->getTable(),
            'subject_id' => $subject->getKey(),
            'site_id' => $subject->site_id ?? null,
        ];
        return match (true) {
            $subject instanceof Lead => $base + [
                'lead_id' => $subject->id, 'name' => $subject->displayName(),
                'email' => $subject->email, 'phone' => $subject->phone,
                'source' => $subject->source, 'type' => $subject->type,
                'status' => $subject->status, 'tags' => (array) $subject->tags,
            ],
            $subject instanceof Order => $base + [
                'name' => $subject->customer_name, 'email' => $subject->customer_email,
                'phone' => $subject->customer_phone, 'total' => (int) $subject->total,
                'order_number' => $subject->number, 'status' => $subject->status,
            ],
            $subject instanceof AbandonedCart => $base + [
                'name' => $subject->name, 'email' => $subject->email,
                'phone' => $subject->phone, 'total' => (int) $subject->total,
            ],
            $subject instanceof CalendarBooking => $base + [
                'name' => $subject->name, 'email' => $subject->email,
                'phone' => $subject->phone, 'status' => $subject->status,
                'date' => optional($subject->date)->format('Y-m-d'),
                'start_time' => $subject->start_time,
            ],
            $subject instanceof BookingRequest => $base + [
                'name' => $subject->name, 'email' => $subject->email,
                'phone' => $subject->phone, 'status' => $subject->status,
                'date' => optional($subject->preferred_date)->format('Y-m-d'),
            ],
            default => $base,
        };
    }

    private static function fill(string $text, array $context): string
    {
        return (string) preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/',
            fn ($m) => is_scalar($context[$m[1]] ?? null) ? (string) $context[$m[1]] : '',
            $text
        );
    }

    private static function alreadyLogged(string $event, string $type, int $id, int $withinDays): bool
    {
        return AutomationLog::where('event', $event)
            ->where('subject_type', $type)->where('subject_id', $id)
            ->where('status', 'success')
            ->where('created_at', '>=', now()->subDays($withinDays))
            ->exists();
    }

    private static function log(AutomationRule $rule, string $event, string $status, array $context, string $message): void
    {
        try {
            AutomationLog::create([
                'rule_id' => $rule->id, 'event' => $event, 'action' => $rule->action,
                'status' => $status,
                'subject_type' => $context['subject_type'] ?? null,
                'subject_id' => $context['subject_id'] ?? null,
                'message' => mb_substr($message, 0, 1000),
                'context' => array_intersect_key($context, array_flip([
                    'lead_id', 'name', 'email', 'phone', 'total', 'order_number', 'date', 'start_time',
                ])),
            ]);
        } catch (Throwable) {
            // Logging must not break the trigger path.
        }
    }
}
