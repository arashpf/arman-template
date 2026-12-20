<?php
namespace App\Services\Notifications;

use Illuminate\Support\Facades\Log;

/**
 * Default SMS provider (v8): sends nothing, only writes a masked log line.
 * Safe default until the owner configures a real provider — the hub still
 * records the attempt in notification_logs with provider "log".
 */
class LogSmsProvider implements SmsProvider
{
    public function key(): string { return 'log'; }

    public function send(string $phone, string $message): array
    {
        Log::info('Arman SMS (log provider, not sent)', [
            'phone_hint' => NotificationHub::maskRecipient($phone),
            'length' => mb_strlen($message),
        ]);
        return ['ok' => true, 'reference' => 'log', 'error' => null];
    }
}
