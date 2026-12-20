<?php
namespace App\Services;
use App\Jobs\SendWebhookDelivery;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use Illuminate\Support\Facades\Schema;
use Throwable;
/**
 * Outbound webhooks. Coordinator wiring (commerce controllers are outside
 * this change): call WebhookDispatcher::dispatch('order.created', [...])
 * after an order is created and 'order.paid' after payment; lead.created
 * is fired by LeadService automatically.
 *
 * Every delivery is a queued job (SendWebhookDelivery) signed with
 * HMAC-SHA256 over the exact JSON body:
 *   X-Arman-Event: order.paid
 *   X-Arman-Signature: sha256=<hex hmac>
 *   X-Arman-Delivery: <delivery id>
 * Body envelope: {"event": "...", "created_at": "...", "data": {...}}
 */
class WebhookDispatcher
{
    public const EVENTS = ['order.created', 'order.paid', 'lead.created', 'webhook.ping'];

    /** Queue deliveries for every active webhook subscribed to $event. */
    public static function dispatch(string $event, array $data, ?int $siteId = null): int
    {
        if (!Schema::hasTable('webhooks') || !Schema::hasTable('webhook_deliveries')) return 0;
        $count = 0;
        try {
            $webhooks = Webhook::withoutGlobalScopes()->where('is_active', true)
                ->when($siteId, fn ($q) => $q->where(fn ($w) => $w->whereNull('site_id')->orWhere('site_id', $siteId)))
                ->get();
            foreach ($webhooks as $webhook) {
                if (!$webhook->subscribesTo($event)) continue;
                self::queue($webhook, $event, $data);
                $count++;
            }
        } catch (Throwable) {
            return $count;
        }
        return $count;
    }

    /** Queue one delivery to a specific webhook (panel "test" action). */
    public static function dispatchTo(Webhook $webhook, string $event, array $data): ?WebhookDelivery
    {
        if (!Schema::hasTable('webhook_deliveries')) return null;
        return self::queue($webhook, $event, $data);
    }

    private static function queue(Webhook $webhook, string $event, array $data): WebhookDelivery
    {
        $delivery = WebhookDelivery::create([
            'webhook_id' => $webhook->id,
            'event' => $event,
            'payload' => [
                'event' => $event,
                'created_at' => now()->toIso8601String(),
                'data' => $data,
            ],
            'status' => 'pending',
        ]);
        SendWebhookDelivery::dispatch($delivery->id);
        return $delivery;
    }

    public static function sign(string $body, string $secret): string
    {
        return 'sha256='.hash_hmac('sha256', $body, $secret);
    }

    public static function verify(string $body, string $secret, ?string $signature): bool
    {
        return $signature !== null && hash_equals(self::sign($body, $secret), trim($signature));
    }

    /**
     * SSRF guard: only http/https, and literal private/reserved IPs and
     * localhost names are refused unless ARMAN_WEBHOOK_ALLOW_PRIVATE=true
     * (local development). Hostname DNS rebinding is not fully preventable
     * here; endpoints are admin-configured, which bounds the risk.
     */
    public static function urlAllowed(string $url): bool
    {
        $parts = parse_url($url);
        if (!$parts || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) return false;
        $host = strtolower(trim($parts['host'] ?? '', '[]'));
        if ($host === '') return false;
        if (filter_var(env('ARMAN_WEBHOOK_ALLOW_PRIVATE', false), FILTER_VALIDATE_BOOLEAN)) return true;
        if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local')) return false;
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }
        return true;
    }
}
