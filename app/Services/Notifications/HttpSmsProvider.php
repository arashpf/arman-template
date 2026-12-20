<?php
namespace App\Services\Notifications;

use App\Services\Security\OutboundUrlGuard;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Generic HTTP SMS provider (v8): POSTs JSON {to, message, sender} to the
 * configured provider endpoint. The endpoint must pass the SSRF guard
 * (https, public host) and the API token comes from the environment only
 * (ARMAN_V8_SMS_TOKEN) — never from settings/DB, never logged.
 * Providers with a different payload shape get their own SmsProvider
 * implementation; this covers the common webhook-style gateways.
 */
class HttpSmsProvider implements SmsProvider
{
    public function key(): string { return 'http'; }

    public function send(string $phone, string $message): array
    {
        $endpoint = (string) config('arman.v8.notifications.sms.endpoint', '');
        if ($endpoint === '') {
            return ['ok' => false, 'reference' => null, 'error' => 'نشانی ارائه‌دهنده پیامک تنظیم نشده است.'];
        }
        $guard = OutboundUrlGuard::validate($endpoint, ['https_only' => true]);
        if (empty($guard['ok'])) {
            return ['ok' => false, 'reference' => null,
                'error' => 'نشانی ارائه‌دهنده پیامک مجاز نیست: '.($guard['reason'] ?? '')];
        }
        try {
            $request = Http::timeout(10)->acceptJson();
            $token = env('ARMAN_V8_SMS_TOKEN');
            if ($token) $request = $request->withToken((string) $token);
            $response = $request->post($endpoint, [
                'to' => $phone,
                'message' => $message,
                'sender' => config('arman.v8.notifications.sms.sender'),
            ]);
            if ($response->successful()) {
                return ['ok' => true,
                    'reference' => (string) ($response->json('id') ?? $response->json('reference') ?? ''),
                    'error' => null];
            }
            return ['ok' => false, 'reference' => null,
                'error' => 'ارائه‌دهنده پیامک پاسخ ناموفق داد ('.$response->status().').'];
        } catch (Throwable $e) {
            return ['ok' => false, 'reference' => null,
                'error' => 'ارسال پیامک ناموفق بود: '.mb_substr($e->getMessage(), 0, 200)];
        }
    }
}
