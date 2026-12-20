<?php
namespace App\Services\Commerce;

use App\Models\UserSubscription;

/**
 * Manual fallback gateway (v8 default): the configured gateway cannot
 * charge recurring payments (e.g. Zibal has no tokenized recurring charge
 * wired here), so no charge is attempted. SubscriptionService records a
 * manual_required attempt, notifies the customer and keeps access during
 * the grace period until a manual payment renews the subscription.
 */
class ManualRecurringGateway implements RecurringChargeGateway
{
    public function key(): string { return 'manual'; }

    public function supportsRecurring(): bool { return false; }

    public function charge(UserSubscription $subscription, int $amount, string $idempotencyKey): array
    {
        return ['ok' => false, 'reference' => null,
            'error' => 'درگاه فعلی پرداخت دوره‌ای خودکار را پشتیبانی نمی‌کند؛ پرداخت دستی لازم است.',
            'retryable' => false];
    }
}
