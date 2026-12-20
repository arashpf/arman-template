<?php
namespace App\Services\Commerce;
use App\Models\Order;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Support\CurrentSite;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Customer wallet (v5). All mutations are atomic: one DB transaction locks
 * the user row (SELECT ... FOR UPDATE where supported), checks/updates the
 * cached users.wallet_balance and writes the wallet_transactions ledger row.
 * Pass a stable $reference (e.g. "order:123:wallet") to make retries
 * idempotent — a second call with the same reference returns the original
 * transaction without moving money again. Amounts are Toman integers.
 */
class WalletService
{
    public static function available(): bool
    {
        try {
            return Schema::hasTable('wallet_transactions') && Schema::hasColumn('users', 'wallet_balance');
        } catch (\Throwable) {
            return false;
        }
    }

    public static function balance(User|int $user): int
    {
        $id = $user instanceof User ? $user->id : $user;
        return (int) (User::query()->whereKey($id)->value('wallet_balance') ?? 0);
    }

    public static function credit(User $user, int $amount, ?string $reference = null, ?string $description = null, ?Order $order = null): WalletTransaction
    {
        return self::move($user, 'credit', $amount, $reference, $description, $order);
    }

    /** @throws DomainException when the balance is insufficient */
    public static function debit(User $user, int $amount, ?string $reference = null, ?string $description = null, ?Order $order = null): WalletTransaction
    {
        return self::move($user, 'debit', $amount, $reference, $description, $order);
    }

    /** Signed admin adjustment (positive = credit, negative = debit). */
    public static function adjust(User $user, int $signedAmount, ?string $description = null): ?WalletTransaction
    {
        if ($signedAmount === 0) return null;
        return $signedAmount > 0
            ? self::credit($user, $signedAmount, null, $description ?: 'اصلاح دستی مدیر')
            : self::debit($user, -$signedAmount, null, $description ?: 'اصلاح دستی مدیر');
    }

    /** How much of $amount the wallet can cover right now. */
    public static function coverable(User $user, int $amount): int
    {
        return max(0, min($amount, self::balance($user)));
    }

    private static function move(User $user, string $type, int $amount, ?string $reference, ?string $description, ?Order $order): WalletTransaction
    {
        if ($amount <= 0) throw new InvalidArgumentException('مبلغ کیف پول باید مثبت باشد.');
        if (!self::available()) throw new DomainException('کیف پول هنوز فعال نشده است (مایگریشن نسخه ۵ اجرا نشده).');

        $transaction = DB::transaction(function () use ($user, $type, $amount, $reference, $description, $order): WalletTransaction {
            if ($reference !== null && $reference !== '') {
                $existing = WalletTransaction::withoutGlobalScopes()
                    ->where('reference', $reference)->lockForUpdate()->first();
                if ($existing) return $existing;
            }
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            $balance = (int) $locked->wallet_balance;
            $newBalance = $type === 'credit' ? $balance + $amount : $balance - $amount;
            if ($newBalance < 0) {
                throw new DomainException('موجودی کیف پول کافی نیست.');
            }
            $locked->forceFill(['wallet_balance' => $newBalance])->saveQuietly();
            $user->forceFill(['wallet_balance' => $newBalance]);

            return WalletTransaction::create([
                'site_id' => $order?->site_id ?? $locked->site_id ?? CurrentSite::id(),
                'user_id' => $locked->id,
                'order_id' => $order?->id,
                'type' => $type,
                'amount' => $amount,
                'balance_after' => $newBalance,
                'reference' => $reference ?: null,
                'description' => $description,
            ]);
        });
        // V8 accounting (idempotent by wallet transaction id, opt-in).
        try { \App\Services\Accounting\LedgerService::recordWallet($transaction); } catch (\Throwable) {}
        return $transaction;
    }
}
