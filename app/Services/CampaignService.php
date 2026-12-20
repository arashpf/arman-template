<?php
namespace App\Services;

use App\Jobs\SendEmailCampaign;
use App\Mail\CampaignMail;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Models\Lead;
use App\Models\NewsletterSubscriber;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Simple email campaigns over the existing newsletter subscribers and CRM
 * leads. Segmentation: audience (subscribers|leads|both) + lead tag/status/
 * type. Sending is queued (SendEmailCampaign) and only happens when a real
 * mailer is configured — with the log/array mailer nothing is "sent" and the
 * campaign stays queued with a clear error instead of silently pretending.
 * Every email carries a per-recipient signed unsubscribe link +
 * List-Unsubscribe. V6: optional sanitized HTML body with a plain-text
 * alternative, anonymous open/click stats (signed token, no IP/UA stored)
 * and atomic per-recipient send claiming so retries never double-send.
 */
class CampaignService
{
    /** True when a real mail transport (not log/array) and a From are set. */
    public static function mailConfigured(): bool
    {
        $mailer = (string) config('mail.default', 'log');
        if (in_array($mailer, ['log', 'array', ''], true)) return false;
        $from = config('mail.from.address');
        return is_string($from) && filter_var($from, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Resolve the segment to a deduped [email => [name, source, source_id]] map.
     * Only confirmed, not-unsubscribed subscribers and leads with an email
     * who are not spam/lost are ever included.
     */
    public static function resolveRecipients(EmailCampaign $campaign): array
    {
        $segment = (array) $campaign->segment;
        $audience = $segment['audience'] ?? 'subscribers';
        $out = [];

        if (in_array($audience, ['subscribers', 'both'], true)) {
            NewsletterSubscriber::query()
                ->whereNotNull('confirmed_at')->whereNull('unsubscribed_at')
                ->chunkById(500, function ($rows) use (&$out): void {
                    foreach ($rows as $row) {
                        $email = strtolower(trim((string) $row->email));
                        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                            $out[$email] = ['name' => $row->name, 'source' => 'subscriber', 'source_id' => $row->id];
                        }
                    }
                });
        }

        if (in_array($audience, ['leads', 'both'], true)) {
            $query = Lead::withoutGlobalScopes()
                ->whereNotNull('email')->where('email', '!=', '')
                ->whereNotIn('status', ['spam', 'lost'])
                ->when($campaign->site_id, fn ($q) => $q->where(fn ($w) => $w->where('site_id', $campaign->site_id)->orWhereNull('site_id')))
                ->when(!empty($segment['lead_status']), fn ($q) => $q->where('status', $segment['lead_status']))
                ->when(!empty($segment['lead_type']), fn ($q) => $q->where('type', $segment['lead_type']))
                ->when(!empty($segment['lead_source']), fn ($q) => $q->where('source', $segment['lead_source']));
            $tags = array_values(array_filter(array_map('strval', (array) ($segment['tags'] ?? []))));
            $query->chunkById(500, function ($rows) use (&$out, $tags): void {
                foreach ($rows as $lead) {
                    if ($tags && !array_intersect($tags, (array) $lead->tags)) continue;
                    $email = strtolower(trim((string) $lead->email));
                    if (filter_var($email, FILTER_VALIDATE_EMAIL) && !isset($out[$email])) {
                        $out[$email] = ['name' => $lead->name, 'source' => 'lead', 'source_id' => $lead->id];
                    }
                }
            });
            // Never mail someone who unsubscribed from the newsletter.
            $unsubscribed = NewsletterSubscriber::whereNotNull('unsubscribed_at')
                ->whereIn('email', array_keys($out))->pluck('email')
                ->map(fn ($e) => strtolower((string) $e))->all();
            foreach ($unsubscribed as $email) unset($out[$email]);
        }

        return $out;
    }

    /** Build recipient rows and queue the send. Returns recipient count. */
    public static function queue(EmailCampaign $campaign): int
    {
        if (!in_array($campaign->status, ['draft', 'failed'], true)) {
            throw new RuntimeException('این کمپین قبلاً در صف ارسال قرار گرفته یا ارسال شده است؛ ارسال دوباره به همان مشترک‌ها انجام نمی‌شود.');
        }
        if (!self::mailConfigured()) {
            throw new RuntimeException('ایمیل روی سایت کانفیگ نشده است (MAIL_MAILER واقعی و MAIL_FROM_ADDRESS لازم است)؛ کمپین ارسال نشد.');
        }
        $recipients = self::resolveRecipients($campaign);
        if (!$recipients) {
            throw new RuntimeException('برای این بخش‌بندی هیچ گیرنده واجد شرایطی پیدا نشد.');
        }
        foreach ($recipients as $email => $meta) {
            // Unique (campaign_id, email): a re-queue after failure only
            // resets failed rows, never duplicates a subscriber.
            $row = EmailCampaignRecipient::firstOrCreate(
                ['campaign_id' => $campaign->id, 'email' => $email],
                $meta + ['token' => Str::random(48), 'status' => 'pending']
            );
            if ($row->status === 'failed') $row->update(['status' => 'pending', 'error' => null]);
        }
        $campaign->update([
            'status' => 'queued',
            'recipients_count' => $campaign->recipients()->count(),
        ]);
        SendEmailCampaign::dispatch($campaign->id);
        return count($recipients);
    }

    /** Send to all pending recipients (called by the queued job). */
    public static function sendPending(EmailCampaign $campaign): void
    {
        if (!self::mailConfigured()) {
            $campaign->update(['status' => 'failed']);
            $campaign->recipients()->where('status', 'pending')
                ->update(['status' => 'skipped', 'error' => 'ایمیل کانفیگ نشده است']);
            return;
        }
        $campaign->update(['status' => 'sending']);
        $siteName = (string) (Setting::get('site_name') ?: config('app.name'));

        $campaign->recipients()->where('status', 'pending')
            ->chunkById(100, function ($rows) use ($campaign, $siteName): void {
                foreach ($rows as $recipient) {
                    // Atomic claim: a second worker/retry sees 'sending'
                    // and skips, so nobody receives the campaign twice.
                    $claimed = EmailCampaignRecipient::whereKey($recipient->id)
                        ->where('status', 'pending')->update(['status' => 'sending']);
                    if (!$claimed) continue;
                    // Re-check unsubscribe at send time, not just queue time.
                    $stillSubscribed = !NewsletterSubscriber::where('email', $recipient->email)
                        ->whereNotNull('unsubscribed_at')->exists();
                    if (!$stillSubscribed) {
                        $recipient->update(['status' => 'skipped', 'error' => 'لغو اشتراک']);
                        continue;
                    }
                    $vars = ['name' => $recipient->name ?: '', 'email' => $recipient->email, 'site_name' => $siteName];
                    try {
                        Mail::to($recipient->email)->send(new CampaignMail(
                            EmailTemplateRenderer::substitute($campaign->subject, $vars, subject: true),
                            // substitute() escapes values; the view escapes again
                            // via e(), so decode entities back to plain text first.
                            html_entity_decode(EmailTemplateRenderer::substitute($campaign->body, $vars), ENT_QUOTES, 'UTF-8'),
                            self::unsubscribeUrl($recipient),
                            $siteName,
                            self::renderHtml($campaign, $recipient, $vars),
                            self::openPixelUrl($recipient),
                        ));
                        $recipient->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
                    } catch (Throwable $e) {
                        $recipient->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500)]);
                    }
                }
            });

        $campaign->refresh();
        $campaign->update([
            'status' => 'sent',
            'sent_at' => now(),
            'sent_count' => $campaign->recipients()->where('status', 'sent')->count(),
            'failed_count' => $campaign->recipients()->where('status', 'failed')->count(),
        ]);
    }

    /** Signed unsubscribe URL (tampering with the token breaks it). */
    public static function unsubscribeUrl(EmailCampaignRecipient $recipient): ?string
    {
        return Route::has('campaign.unsubscribe')
            ? \Illuminate\Support\Facades\URL::signedRoute('campaign.unsubscribe', ['token' => $recipient->token])
            : url('/campaign/unsubscribe/'.$recipient->token);
    }

    /**
     * Sanitized HTML body with variables substituted and links rewritten
     * to the signed click tracker. Returns null for plain-text campaigns.
     */
    public static function renderHtml(EmailCampaign $campaign, EmailCampaignRecipient $recipient, array $vars): ?string
    {
        $html = trim((string) ($campaign->body_html ?? ''));
        if ($html === '') return null;
        $html = EmailTemplateRenderer::substitute($html, $vars);
        $html = \App\Support\HtmlSanitizer::clean($html);
        if (!Route::has('campaign.click') || empty($recipient->tracking_token)) return $html;
        return preg_replace_callback(
            '/href="(https?:\/\/[^"]+)"/i',
            fn ($m) => 'href="'.e(\Illuminate\Support\Facades\URL::signedRoute('campaign.click', [
                'token' => $recipient->tracking_token, 'url' => html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'),
            ])).'"',
            $html
        );
    }

    public static function openPixelUrl(EmailCampaignRecipient $recipient): ?string
    {
        return Route::has('campaign.open') && !empty($recipient->tracking_token)
            ? \Illuminate\Support\Facades\URL::signedRoute('campaign.open', ['token' => $recipient->tracking_token])
            : null;
    }

    /** Record an open (unique per recipient). No IP/UA is stored. */
    public static function recordOpen(string $trackingToken): bool
    {
        $recipient = EmailCampaignRecipient::where('tracking_token', $trackingToken)->first();
        if (!$recipient) return false;
        if (!$recipient->opened_at) {
            $recipient->forceFill(['opened_at' => now(), 'open_count' => 1])->saveQuietly();
            $recipient->campaign?->increment('opens_count');
        }
        return true;
    }

    /** Record a click. No IP/UA is stored. */
    public static function recordClick(string $trackingToken): bool
    {
        $recipient = EmailCampaignRecipient::where('tracking_token', $trackingToken)->first();
        if (!$recipient) return false;
        $recipient->increment('click_count');
        $recipient->forceFill(['last_clicked_at' => now()])->saveQuietly();
        $recipient->campaign?->increment('clicks_count');
        return true;
    }

    /** One-click unsubscribe: marks the source subscriber/lead opted out. */
    public static function unsubscribeByToken(string $token): bool
    {
        $recipient = EmailCampaignRecipient::where('token', $token)->first();
        if (!$recipient) return false;
        NewsletterSubscriber::where('email', $recipient->email)
            ->update(['unsubscribed_at' => now()]);
        // Keep a subscriber row so future campaigns know about the opt-out
        // even when the recipient originally came from leads.
        NewsletterSubscriber::firstOrCreate(
            ['email' => $recipient->email],
            ['token' => Str::random(48), 'unsubscribed_at' => now()]
        );
        if ($recipient->source === 'lead' && $recipient->source_id) {
            $lead = Lead::withoutGlobalScopes()->find($recipient->source_id);
            if ($lead) {
                $tags = array_values(array_unique([...(array) $lead->tags, 'لغو اشتراک ایمیل']));
                $lead->update(['tags' => $tags]);
            }
        }
        return true;
    }
}
