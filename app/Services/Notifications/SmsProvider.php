<?php
namespace App\Services\Notifications;

/**
 * SMS provider abstraction (v8). Implementations must never log the full
 * message with credentials; the hub logs masked recipients only.
 */
interface SmsProvider
{
    public function key(): string;

    /**
     * @return array{ok:bool,reference:?string,error:?string}
     */
    public function send(string $phone, string $message): array;
}
