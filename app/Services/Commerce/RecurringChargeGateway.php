<?php
namespace App\Services\Commerce;

use App\Models\UserSubscription;

/**
 * Recurring-charge gateway abstraction (v8).
 *
 * Implementations charge a previously tokenized payment method. The token
 * is an opaque gateway reference obtained during a customer-present
 * checkout at the gateway — this application NEVER receives, stores or
 * logs a card number/PAN/CVV. supportsRecurring()=false means the
 * subscription falls back to manual payment (reminder + grace period).
 *
 * charge() must be idempotent for a given $idempotencyKey at the gateway
 * (or deduplicate on it) so scheduler retries cannot double-charge.
 *
 * @phpstan-type ChargeResult array{ok:bool,reference:?string,error:?string,retryable:bool}
 */
interface RecurringChargeGateway
{
    public function key(): string;

    public function supportsRecurring(): bool;

    /**
     * @return array{ok:bool,reference:?string,error:?string,retryable:bool}
     */
    public function charge(UserSubscription $subscription, int $amount, string $idempotencyKey): array;
}
