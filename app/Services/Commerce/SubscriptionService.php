<?php
namespace App\Services\Commerce;

use App\Models\Order;
use App\Models\SubscriptionChargeAttempt;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use App\Support\Modules;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * Recurring subscriptions (v7 + v8 recurring charges). No card is ever
 * stored: v8 charges only an opaque gateway token (encrypted, hidden)
 * through RecurringChargeGateway, with bounded retries + backoff, a grace
 * period (past_due stays usable) and customer notification on failure.
 * When the gateway cannot charge recurring payments (default "manual"),
 * a manual_required attempt is recorded and renewal waits for a manual
 * payment. processDue() reminds, charges due auto-renewals, then expires
 * lapsed rows (after grace).
 */
class SubscriptionService
{
    public static function subscribe(User $user, SubscriptionPlan $plan, ?Order $order = null, bool $paid = false): UserSubscription
    {
        if (!$plan->is_active) throw new RuntimeException('این پلن اشتراک فعال نیست.');
        if ($plan->site_id && $order?->site_id && (int) $plan->site_id !== (int) $order->site_id) {
            throw new RuntimeException('پلن اشتراک متعلق به سایت دیگری است.');
        }
        return DB::transaction(function () use ($user, $plan, $order, $paid): UserSubscription {
            // One usable subscription per user+plan: re-subscribe renews it.
            $existing = UserSubscription::withoutGlobalScopes()
                ->where('user_id', $user->id)->where('plan_id', $plan->id)
                ->usable()->lockForUpdate()->first();
            if ($existing) return self::renew($existing, $paid || (int) $plan->price <= 0);

            $trial = (int) $plan->trial_days > 0;
            $days = $trial ? (int) $plan->trial_days : max(1, (int) $plan->interval_days);
            if (!$trial && (int) $plan->price > 0 && !$paid) {
                throw new RuntimeException('برای فعال‌سازی اشتراک، پرداخت باید تأیید شده باشد.');
            }
            $subscription = UserSubscription::create([
                'site_id' => $plan->site_id,
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'order_id' => $order?->id,
                'status' => $trial ? 'trialing' : 'active',
                'starts_at' => now(),
                'current_period_end' => now()->addDays($days),
                'auto_renew' => false,
            ]);
            Modules::hook('subscription.started', $subscription);
            return $subscription;
        });
    }

    /** Extend by one interval from max(now, period end). Payment pre-confirmed. */
    public static function renew(UserSubscription $subscription, bool $paid = true): UserSubscription
    {
        if (!$paid) throw new RuntimeException('تمدید بدون پرداخت تأییدشده ممکن نیست.');
        return DB::transaction(function () use ($subscription): UserSubscription {
            $locked = UserSubscription::withoutGlobalScopes()->lockForUpdate()->findOrFail($subscription->id);
            if ($locked->status === 'cancelled' && !$locked->cancel_at_period_end) {
                throw new RuntimeException('اشتراک لغوشده قابل تمدید نیست؛ اشتراک جدید بسازید.');
            }
            $plan = $locked->plan()->withoutGlobalScopes()->firstOrFail();
            $base = $locked->current_period_end && $locked->current_period_end->isFuture()
                ? $locked->current_period_end : now();
            $periodEnd = $base->copy()->addDays(max(1, (int) $plan->interval_days));
            $locked->update([
                'status' => 'active',
                'current_period_end' => $periodEnd,
                'cancel_at_period_end' => false,
                'cancelled_at' => null,
                'reminder_sent_at' => null,
            ] + (Schema::hasColumn('user_subscriptions', 'next_charge_at') ? [
                'charge_attempts' => 0,
                'next_charge_at' => $locked->auto_renew ? $periodEnd : null,
                'grace_ends_at' => null,
                'last_charge_error' => null,
            ] : []));
            Modules::hook('subscription.renewed', $locked);
            return $locked->refresh();
        });
    }

    /** Cancel now, or at period end when $atPeriodEnd (access kept until then). */
    public static function cancel(UserSubscription $subscription, bool $atPeriodEnd = true): UserSubscription
    {
        return DB::transaction(function () use ($subscription, $atPeriodEnd): UserSubscription {
            $locked = UserSubscription::withoutGlobalScopes()->lockForUpdate()->findOrFail($subscription->id);
            if (in_array($locked->status, ['cancelled', 'expired'], true)) return $locked;
            if ($atPeriodEnd && $locked->isUsable()) {
                $locked->update(['cancel_at_period_end' => true, 'auto_renew' => false]);
            } else {
                $locked->update([
                    'status' => 'cancelled', 'cancel_at_period_end' => false,
                    'cancelled_at' => now(), 'auto_renew' => false,
                ]);
            }
            Modules::hook('subscription.cancelled', $locked);
            return $locked->refresh();
        });
    }

    /** Subscriptions ending within $days that have not been reminded this period. */
    public static function dueReminders(int $days = 3): Collection
    {
        return UserSubscription::withoutGlobalScopes()->with(['user', 'plan'])
            ->whereIn('status', ['trialing', 'active'])
            ->whereNotNull('current_period_end')
            ->whereBetween('current_period_end', [now(), now()->addDays(max(0, $days))])
            ->whereNull('reminder_sent_at')->orderBy('current_period_end')->get();
    }

    /**
     * Daily job body: mark reminders (hook "subscription.reminder"),
     * attempt due recurring charges (v8), then expire lapsed rows —
     * past_due rows only after their grace period ends.
     * @return array{reminded:int,expired:int,charged:int,charge_failed:int,manual:int}
     */
    public static function processDue(int $reminderDays = 3, ?RecurringChargeGateway $gateway = null): array
    {
        $reminded = 0;
        foreach (self::dueReminders($reminderDays) as $subscription) {
            $subscription->forceFill(['reminder_sent_at' => now()])->saveQuietly();
            Modules::hook('subscription.reminder', $subscription);
            $reminded++;
        }
        $charges = self::processDueCharges($gateway);
        $expired = UserSubscription::withoutGlobalScopes()
            ->where(fn ($q) => $q
                ->where(fn ($a) => $a->whereIn('status', ['trialing', 'active'])
                    ->whereNotNull('current_period_end')->where('current_period_end', '<', now())
                    ->where(fn ($b) => $b->where('auto_renew', false)
                        ->orWhereNull('next_charge_at')->orWhere('next_charge_at', '<', now()->subDays(30))))
                ->orWhere(fn ($a) => $a->where('status', 'past_due')
                    ->where(fn ($b) => $b->whereNull('grace_ends_at')->orWhere('grace_ends_at', '<', now()))))
            ->update(['status' => 'expired']);
        return ['reminded' => $reminded, 'expired' => (int) $expired] + $charges;
    }

    // ---- V8 recurring charges -------------------------------------------

    /**
     * Attach a gateway payment token (from a customer-present gateway
     * checkout) and enable auto-renew. Card numbers are refused outright:
     * a 13–19 digit value is a PAN, not a token, and must never be stored.
     */
    public static function attachPaymentToken(UserSubscription $subscription, string $gateway, string $token): UserSubscription
    {
        $token = trim($token);
        $digits = preg_replace('/[\s-]/', '', $token);
        if ($token === '' || mb_strlen($token) > 500
            || (ctype_digit((string) $digits) && strlen((string) $digits) >= 13 && strlen((string) $digits) <= 19)) {
            throw new RuntimeException('توکن پرداخت معتبر نیست؛ شماره کارت هرگز ذخیره نمی‌شود، فقط توکن درگاه را وارد کنید.');
        }
        if (!Schema::hasColumn('user_subscriptions', 'payment_token')) {
            throw new RuntimeException('مایگریشن نسخه ۸ اجرا نشده است.');
        }
        $subscription->forceFill([
            'payment_gateway' => mb_substr(trim($gateway) ?: 'manual', 0, 40),
            'payment_token' => $token,
            'auto_renew' => true,
            'next_charge_at' => $subscription->current_period_end,
            'charge_attempts' => 0,
            'last_charge_error' => null,
        ])->save();
        return $subscription->refresh();
    }

    public static function detachPaymentToken(UserSubscription $subscription): UserSubscription
    {
        if (Schema::hasColumn('user_subscriptions', 'payment_token')) {
            $subscription->forceFill([
                'payment_token' => null, 'payment_gateway' => null,
                'auto_renew' => false, 'next_charge_at' => null,
            ])->save();
        }
        return $subscription->refresh();
    }

    /** Resolve the configured gateway; unknown/manual => manual fallback. */
    public static function gateway(?string $key = null): RecurringChargeGateway
    {
        $key = $key ?? (string) config('arman.v8.subscriptions.gateway', 'manual');
        if ($key !== 'manual' && class_exists($key)) {
            $instance = app($key);
            if ($instance instanceof RecurringChargeGateway) return $instance;
        }
        return new ManualRecurringGateway();
    }

    /**
     * Attempt every due auto-renewal charge once. Success renews the
     * period; failure schedules the next attempt with backoff, moves the
     * subscription to past_due with a grace window and notifies the
     * customer. Manual gateway => manual_required + notification, no retry
     * storm (next check after the grace period).
     *
     * @return array{charged:int,charge_failed:int,manual:int}
     */
    public static function processDueCharges(?RecurringChargeGateway $gateway = null): array
    {
        $result = ['charged' => 0, 'charge_failed' => 0, 'manual' => 0];
        if (!Schema::hasTable('subscription_charge_attempts')
            || !Schema::hasColumn('user_subscriptions', 'next_charge_at')) {
            return $result;
        }
        $gateway ??= self::gateway();
        $maxAttempts = max(1, (int) config('arman.v8.subscriptions.max_attempts', 4));
        $backoff = array_values(array_map('intval', (array) config('arman.v8.subscriptions.retry_backoff_days', [1, 3, 7])));
        $graceDays = max(0, (int) config('arman.v8.subscriptions.grace_days', 7));

        $due = UserSubscription::withoutGlobalScopes()->with(['user', 'plan'])
            ->where('auto_renew', true)
            ->whereIn('status', ['trialing', 'active', 'past_due'])
            ->where('cancel_at_period_end', false)
            ->whereNotNull('next_charge_at')->where('next_charge_at', '<=', now())
            ->orderBy('next_charge_at')->limit(200)->get();

        foreach ($due as $subscription) {
            $plan = $subscription->plan;
            if (!$plan) continue;
            $amount = max(0, (int) $plan->price);
            $attemptNumber = (int) $subscription->charge_attempts + 1;
            $periodKey = optional($subscription->current_period_end)->format('YmdHis') ?? 'open';
            $attempt = SubscriptionChargeAttempt::firstOrCreate(
                ['idempotency_key' => 'sub:'.$subscription->id.':'.$periodKey.':'.$attemptNumber],
                [
                    'site_id' => $subscription->site_id,
                    'user_subscription_id' => $subscription->id,
                    'amount' => $amount, 'status' => 'processing',
                    'gateway' => $gateway->key(),
                    'attempt_number' => $attemptNumber,
                    'scheduled_at' => $subscription->next_charge_at,
                    'attempted_at' => now(),
                ]);
            if ($attempt->status === 'succeeded') continue; // replay

            if ($amount <= 0) {
                $attempt->update(['status' => 'succeeded', 'gateway_reference' => 'free-plan']);
                self::renew($subscription, true);
                $result['charged']++;
                continue;
            }
            if (!$gateway->supportsRecurring() || !$subscription->hasPaymentToken()) {
                $attempt->update(['status' => 'manual_required',
                    'error' => 'پرداخت دوره‌ای خودکار در دسترس نیست؛ پرداخت دستی لازم است.']);
                $subscription->forceFill([
                    'status' => 'past_due',
                    'grace_ends_at' => $subscription->grace_ends_at ?? now()->addDays($graceDays),
                    'next_charge_at' => now()->addDays(max(1, $graceDays)),
                    'last_charge_error' => 'manual_required',
                ])->saveQuietly();
                self::notifyChargeFailed($subscription, manual: true);
                $result['manual']++;
                continue;
            }

            try {
                $charge = $gateway->charge($subscription, $amount, (string) $attempt->idempotency_key);
            } catch (Throwable $e) {
                $charge = ['ok' => false, 'reference' => null, 'error' => $e->getMessage(), 'retryable' => true];
            }
            if (!empty($charge['ok'])) {
                $attempt->update(['status' => 'succeeded',
                    'gateway_reference' => $charge['reference'] ?? null, 'error' => null]);
                $subscription->forceFill(['last_charge_at' => now()])->saveQuietly();
                self::renew($subscription->refresh(), true);
                Modules::hook('subscription.charged', $subscription);
                $result['charged']++;
                continue;
            }
            $attempt->update(['status' => 'failed',
                'gateway_reference' => $charge['reference'] ?? null,
                'error' => mb_substr((string) ($charge['error'] ?? 'charge failed'), 0, 500)]);
            $exhausted = $attemptNumber >= $maxAttempts || empty($charge['retryable']);
            $delay = $backoff[min($attemptNumber - 1, max(0, count($backoff) - 1))] ?? 1;
            $subscription->forceFill([
                'status' => 'past_due',
                'charge_attempts' => $attemptNumber,
                'grace_ends_at' => $subscription->grace_ends_at ?? now()->addDays($graceDays),
                'next_charge_at' => $exhausted ? null : now()->addDays(max(1, $delay)),
                'last_charge_error' => mb_substr((string) ($charge['error'] ?? ''), 0, 500),
            ])->saveQuietly();
            self::notifyChargeFailed($subscription, manual: false);
            Modules::hook('subscription.charge_failed', $subscription);
            $result['charge_failed']++;
        }
        return $result;
    }

    /** Customer notification for a failed/manual renewal (never throws). */
    private static function notifyChargeFailed(UserSubscription $subscription, bool $manual): void
    {
        try {
            $user = $subscription->user;
            if (!$user) return;
            \App\Services\Notifications\NotificationHub::sendToUser($user, 'subscription_charge_failed', [
                'plan_name' => $subscription->plan?->name ?? '',
                'grace_ends_at' => optional($subscription->grace_ends_at)->format('Y-m-d') ?? '',
                'manual' => $manual ? '1' : '0',
            ], ['email', 'panel', 'sms'], $subscription->site_id);
        } catch (Throwable) {
            // Notification problems must not break the scheduler.
        }
    }

    public static function userHasActive(User $user, ?int $planId = null): bool
    {
        return UserSubscription::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->when($planId, fn ($q) => $q->where('plan_id', $planId))
            ->usable()->exists();
    }
}
