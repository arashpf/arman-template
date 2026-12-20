<?php
namespace App\Jobs;
use App\Models\WebhookDelivery;
use App\Services\Security\OutboundUrlGuard;
use App\Services\WebhookDispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;
/**
 * Sends one webhook delivery with HMAC-SHA256 signature and retries with
 * backoff (queue worker required: php artisan queue:work). After the last
 * attempt the delivery is marked failed; the webhook failure_count grows.
 */
class SendWebhookDelivery implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;
    public int $timeout = 20;
    /** @var int[] seconds between attempts */
    public array $backoff = [60, 300, 900, 3600];

    public function __construct(public int $deliveryId) {}

    public function handle(): void
    {
        $delivery = WebhookDelivery::with('webhook')->find($this->deliveryId);
        if (!$delivery || $delivery->status === 'delivered') return;
        $webhook = $delivery->webhook;
        if (!$webhook || !$webhook->is_active) {
            $delivery->update(['status' => 'failed', 'error' => 'وب‌هوک غیرفعال یا حذف شده است.']);
            return;
        }
        $guard = OutboundUrlGuard::webhook((string) $webhook->url);
        if (!($guard['ok'] ?? false)) {
            $delivery->update(['status' => 'failed', 'error' => 'نشانی وب‌هوک مجاز نیست (SSRF guard).']);
            $webhook->increment('failure_count');
            return;
        }

        $body = json_encode($delivery->payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $delivery->increment('attempts');
        try {
            $response = Http::timeout(10)
                ->withoutRedirecting()
                ->withOptions(['curl' => [CURLOPT_RESOLVE => $guard['curl_resolve'] ?? []]])
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-Arman-Event' => $delivery->event,
                    'X-Arman-Signature' => WebhookDispatcher::sign($body, (string) $webhook->secret),
                    'X-Arman-Delivery' => (string) $delivery->id,
                ])
                ->withBody($body, 'application/json')
                ->post($webhook->url);
        } catch (Throwable $e) {
            $this->failAttempt($delivery, null, null, $e->getMessage());
            return;
        }

        if ($response->successful()) {
            $delivery->update([
                'status' => 'delivered', 'response_code' => $response->status(),
                'response_body' => mb_substr($response->body(), 0, 2000),
                'error' => null, 'delivered_at' => now(), 'next_retry_at' => null,
            ]);
            $webhook->forceFill(['last_triggered_at' => now(), 'failure_count' => 0])->save();
            return;
        }
        $this->failAttempt($delivery, $response->status(), mb_substr($response->body(), 0, 2000), 'HTTP '.$response->status());
    }

    private function failAttempt(WebhookDelivery $delivery, ?int $code, ?string $body, string $error): void
    {
        $attempts = (int) $delivery->attempts;
        $exhausted = $attempts >= $this->tries;
        $delivery->update([
            'status' => $exhausted ? 'failed' : 'pending',
            'response_code' => $code, 'response_body' => $body, 'error' => $error,
            'next_retry_at' => $exhausted ? null : now()->addSeconds($this->backoff[min($attempts - 1, count($this->backoff) - 1)] ?? 60),
        ]);
        if ($exhausted) {
            $delivery->webhook?->increment('failure_count');
            return;
        }
        // Throw so the queue retries with $backoff.
        throw new RuntimeException('Webhook delivery failed: '.$error);
    }
}
