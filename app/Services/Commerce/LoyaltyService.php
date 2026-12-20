<?php
namespace App\Services\Commerce;
use App\Models\LoyaltyPoint;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Support\CurrentSite;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Loyalty points (v5). Atomic earn/redeem with a signed ledger
 * (loyalty_points) + cached users.loyalty_points_balance, idempotent by
 * $reference. Rates come from settings with safe defaults:
 *   loyalty_earn_amount_per_point  Toman of paid order per 1 point (10000)
 *   loyalty_point_value            Toman value of 1 point on redeem (100)
 *   loyalty_max_redeem_percent     max share of an order payable by points (20)
 *   loyalty_expiry_days            earn expiry in days, 0 = never (365)
 *
 * V6: earn lots carry remaining_points; spends consume lots FIFO and
 * expireDue() removes only the unspent remainder of expired lots.
 */
class LoyaltyService
{
    public static function available(): bool
    {
        try {
            return Schema::hasTable('loyalty_points') && Schema::hasColumn('users', 'loyalty_points_balance');
        } catch (\Throwable) {
            return false;
        }
    }

    public static function balance(User|int $user): int
    {
        $id = $user instanceof User ? $user->id : $user;
        return (int) (User::query()->whereKey($id)->value('loyalty_points_balance') ?? 0);
    }

    public static function earnAmountPerPoint(): int
    {
        return max(1, (int) self::setting('loyalty_earn_amount_per_point', 10000));
    }

    public static function pointValue(): int
    {
        return max(1, (int) self::setting('loyalty_point_value', 100));
    }

    public static function maxRedeemPercent(): int
    {
        return max(0, min(100, (int) self::setting('loyalty_max_redeem_percent', 20)));
    }

    public static function pointsForAmount(int $amount): int
    {
        return $amount <= 0 ? 0 : intdiv($amount, self::earnAmountPerPoint());
    }

    /** Toman discount $points would give on an order of $subtotal. */
    public static function discountFor(int $points, int $subtotal): int
    {
        if ($points <= 0 || $subtotal <= 0) return 0;
        $cap = intdiv($subtotal * self::maxRedeemPercent(), 100);
        return max(0, min($points * self::pointValue(), $subtotal, $cap));
    }

    /** Points needed to reach a Toman discount (rounded up). */
    public static function pointsForDiscount(int $discount): int
    {
        return $discount <= 0 ? 0 : (int) ceil($discount / self::pointValue());
    }

    public static function earn(User $user, int $points, ?string $reference = null, ?string $description = null, ?Order $order = null): LoyaltyPoint
    {
        return self::move($user, 'earn', abs($points), $reference, $description, $order);
    }

    /** @throws DomainException when the points balance is insufficient */
    public static function redeem(User $user, int $points, ?string $reference = null, ?string $description = null, ?Order $order = null): LoyaltyPoint
    {
        return self::move($user, 'redeem', -abs($points), $reference, $description, $order);
    }

    public static function adjust(User $user, int $signedPoints, ?string $description = null): ?LoyaltyPoint
    {
        if ($signedPoints === 0) return null;
        return self::move($user, 'adjust', $signedPoints, null, $description ?: 'اصلاح دستی مدیر', null);
    }

    /**
     * Earn points for a paid order exactly once (reference order:{id}:earn).
     * Returns the ledger row, or null for guest orders / zero points.
     */
    public static function earnForOrder(Order $order): ?LoyaltyPoint
    {
        if (!$order->user_id || !self::available()) return null;
        $points = self::pointsForAmount((int) ($order->paid_amount ?: $order->total));
        if ($points <= 0) return null;
        $user = User::find($order->user_id);
        if (!$user) return null;
        $row = self::earn($user, $points, 'order:'.$order->id.':loyalty-earn',
            'امتیاز خرید سفارش '.$order->number, $order);
        if (Schema::hasColumn('orders', 'loyalty_points_earned')) {
            $order->forceFill(['loyalty_points_earned' => $points])->saveQuietly();
        }
        return $row;
    }

    /** Reverse an order's earned points (cancel/refund), exactly once. */
    public static function refundForOrder(Order $order): ?LoyaltyPoint
    {
        if (!$order->user_id || !self::available()) return null;
        $earned = (int) LoyaltyPoint::withoutGlobalScopes()
            ->where('reference', 'order:'.$order->id.':loyalty-earn')->value('points');
        if ($earned <= 0) return null;
        $user = User::find($order->user_id);
        if (!$user) return null;
        // Clamp to the current balance so a refund never drives it negative.
        $points = min($earned, self::balance($user));
        if ($points <= 0) return null;
        return self::move($user, 'refund', -$points, 'order:'.$order->id.':loyalty-refund',
            'برگشت امتیاز سفارش '.$order->number, $order);
    }

    private static function move(User $user, string $type, int $signedPoints, ?string $reference, ?string $description, ?Order $order): LoyaltyPoint
    {
        if ($signedPoints === 0) throw new InvalidArgumentException('تعداد امتیاز نمی‌تواند صفر باشد.');
        if (!self::available()) throw new DomainException('امتیاز وفاداری هنوز فعال نشده است (مایگریشن نسخه ۵ اجرا نشده).');

        return DB::transaction(function () use ($user, $type, $signedPoints, $reference, $description, $order): LoyaltyPoint {
            if ($reference !== null && $reference !== '') {
                $existing = LoyaltyPoint::withoutGlobalScopes()
                    ->where('reference', $reference)->lockForUpdate()->first();
                if ($existing) return $existing;
            }
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            $newBalance = (int) $locked->loyalty_points_balance + $signedPoints;
            if ($newBalance < 0) throw new DomainException('امتیاز کافی نیست.');
            $locked->forceFill(['loyalty_points_balance' => $newBalance])->saveQuietly();
            $user->forceFill(['loyalty_points_balance' => $newBalance]);

            if ($signedPoints < 0) self::consumeLots($locked->id, -$signedPoints);
            $expiryDays = (int) self::setting('loyalty_expiry_days', 365);
            $values = [
                'site_id' => $order?->site_id ?? $locked->site_id ?? CurrentSite::id(),
                'user_id' => $locked->id,
                'order_id' => $order?->id,
                'type' => $type,
                'points' => $signedPoints,
                'balance_after' => $newBalance,
                'reference' => $reference ?: null,
                'expires_at' => $signedPoints > 0 && $expiryDays > 0 ? now()->addDays($expiryDays) : null,
                'description' => $description,
            ];
            if (Schema::hasColumn('loyalty_points', 'remaining_points')) {
                $values['remaining_points'] = $signedPoints > 0 ? $signedPoints : null;
            }
            return LoyaltyPoint::create($values);
        });
    }

    /** Restore points a cancelled/refunded order had redeemed, exactly once. */
    public static function restoreRedeemedForOrder(Order $order): ?LoyaltyPoint
    {
        if (!$order->user_id || !self::available()) return null;
        $redeemed = (int) LoyaltyPoint::withoutGlobalScopes()
            ->where('reference', 'order:'.$order->id.':loyalty-redeem')->value('points');
        $points = $redeemed < 0 ? -$redeemed : (int) ($order->loyalty_points_used ?? 0);
        if ($points <= 0) return null;
        $user = User::find($order->user_id);
        if (!$user) return null;
        return self::move($user, 'refund', $points, 'order:'.$order->id.':loyalty-restore',
            'برگشت امتیاز مصرف‌شده سفارش '.$order->number, $order);
    }

    /** FIFO-consume unspent earn lots. Caller holds the user row lock. */
    private static function consumeLots(int $userId, int $points): void
    {
        if (!Schema::hasColumn('loyalty_points', 'remaining_points')) return;
        $left = $points;
        $lots = LoyaltyPoint::withoutGlobalScopes()->where('user_id', $userId)
            ->where('points', '>', 0)->where('remaining_points', '>', 0)
            ->orderByRaw('expires_at IS NULL, expires_at')->orderBy('id')
            ->lockForUpdate()->get();
        foreach ($lots as $lot) {
            if ($left <= 0) break;
            $take = min($left, (int) $lot->remaining_points);
            $lot->forceFill(['remaining_points' => (int) $lot->remaining_points - $take])->saveQuietly();
            $left -= $take;
        }
    }

    /**
     * Expire every due earn lot: deduct its unspent remainder (never more
     * than the current balance) and write an 'expire' ledger row per lot.
     * Idempotent — expired lots are stamped and never processed twice.
     *
     * @return array{lots:int,points:int,users:int}
     */
    public static function expireDue(?\DateTimeInterface $at = null): array
    {
        $result = ['lots' => 0, 'points' => 0, 'users' => 0];
        if (!self::available() || !Schema::hasColumn('loyalty_points', 'remaining_points')) return $result;
        $at = $at ? \Illuminate\Support\Carbon::instance(\DateTime::createFromInterface($at)) : now();
        $users = [];
        LoyaltyPoint::withoutGlobalScopes()
            ->where('points', '>', 0)->where('remaining_points', '>', 0)
            ->whereNotNull('expires_at')->where('expires_at', '<=', $at)
            ->whereNull('expired_at')->orderBy('id')
            ->chunkById(100, function ($lots) use (&$result, &$users, $at): void {
                foreach ($lots as $lot) {
                    DB::transaction(function () use ($lot, &$result, &$users, $at): void {
                        $lockedLot = LoyaltyPoint::withoutGlobalScopes()->whereKey($lot->id)->lockForUpdate()->first();
                        if (!$lockedLot || $lockedLot->expired_at || (int) $lockedLot->remaining_points <= 0) return;
                        $user = User::query()->lockForUpdate()->find($lockedLot->user_id);
                        if (!$user) return;
                        $points = min((int) $lockedLot->remaining_points, (int) $user->loyalty_points_balance);
                        $lockedLot->forceFill(['remaining_points' => 0, 'expired_at' => $at])->saveQuietly();
                        if ($points <= 0) return;
                        $newBalance = (int) $user->loyalty_points_balance - $points;
                        $user->forceFill(['loyalty_points_balance' => $newBalance])->saveQuietly();
                        LoyaltyPoint::create([
                            'site_id' => $lockedLot->site_id, 'user_id' => $user->id,
                            'order_id' => $lockedLot->order_id, 'type' => 'expire',
                            'points' => -$points, 'balance_after' => $newBalance,
                            'reference' => 'loyalty-expire:'.$lockedLot->id,
                            'description' => 'انقضای امتیاز کسب‌شده در '.$lockedLot->created_at?->format('Y-m-d'),
                        ]);
                        $result['lots']++; $result['points'] += $points; $users[$user->id] = true;
                    });
                }
            });
        $result['users'] = count($users);
        return $result;
    }

    /** Unspent lots expiring within $days (admin report). */
    public static function expiringSoon(int $days = 30)
    {
        if (!self::available() || !Schema::hasColumn('loyalty_points', 'remaining_points')) return collect();
        return LoyaltyPoint::withoutGlobalScopes()->with('user')
            ->where('points', '>', 0)->where('remaining_points', '>', 0)
            ->whereNotNull('expires_at')->whereNull('expired_at')
            ->whereBetween('expires_at', [now(), now()->addDays(max(1, $days))])
            ->orderBy('expires_at')->limit(500)->get();
    }

    /** Already-expired lots (admin report). */
    public static function expiredLots(int $limit = 500)
    {
        if (!self::available()) return collect();
        return LoyaltyPoint::withoutGlobalScopes()->with('user')
            ->where('type', 'expire')->latest('id')->limit($limit)->get();
    }

    public static function expiryDays(): int
    {
        return max(0, (int) self::setting('loyalty_expiry_days', 365));
    }

    private static function setting(string $key, mixed $default): mixed
    {
        try {
            if (Schema::hasTable('settings')) {
                $value = Setting::get($key);
                if ($value !== null && $value !== '') return $value;
            }
        } catch (\Throwable) {
        }
        return $default;
    }
}
