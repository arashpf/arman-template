<?php
namespace App\Services\Commerce;
use App\Models\GiftCard;
use App\Models\GiftCardRedemption;
use App\Models\Order;
use App\Models\User;
use App\Support\CurrentSite;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Gift cards (v5): issue, validate and atomically redeem (partial spends
 * allowed). Redemption locks the card row inside a DB transaction and is
 * idempotent by $reference (e.g. "order:123:gift-card"), so a retried
 * checkout callback can never spend the same card twice. Codes use an
 * unambiguous alphabet (no 0/O/1/I) and are stored normalised.
 */
class GiftCardService
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function available(): bool
    {
        try {
            return Schema::hasTable('gift_cards');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Issue a new card. Options: site_id, purchaser (User), order,
     * recipient_name, recipient_email, message, expires_at, code (custom).
     */
    public static function issue(int $amount, array $options = []): GiftCard
    {
        if ($amount <= 0) throw new InvalidArgumentException('مبلغ کارت هدیه باید مثبت باشد.');
        if (!self::available()) throw new DomainException('کارت هدیه هنوز فعال نشده است (مایگریشن نسخه ۵ اجرا نشده).');

        $custom = GiftCard::normalizeCode($options['code'] ?? null);
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code = $custom !== '' ? $custom : self::generateCode();
            $exists = GiftCard::withoutGlobalScopes()->where('code', $code)->exists();
            if ($exists) {
                if ($custom !== '') throw new DomainException('این کد کارت هدیه قبلاً ثبت شده است.');
                continue;
            }
            return GiftCard::create([
                'site_id' => $options['site_id'] ?? CurrentSite::id(),
                'code' => $code,
                'initial_amount' => $amount,
                'balance' => $amount,
                'status' => 'active',
                'purchaser_user_id' => ($options['purchaser'] ?? null) instanceof User
                    ? $options['purchaser']->id : ($options['purchaser_user_id'] ?? null),
                'order_id' => ($options['order'] ?? null) instanceof Order
                    ? $options['order']->id : ($options['order_id'] ?? null),
                'recipient_name' => $options['recipient_name'] ?? null,
                'recipient_email' => $options['recipient_email'] ?? null,
                'message' => $options['message'] ?? null,
                'expires_at' => $options['expires_at'] ?? null,
            ]);
        }
        throw new DomainException('ساخت کد یکتای کارت هدیه ممکن نشد؛ دوباره تلاش کنید.');
    }

    public static function generateCode(int $length = 16): string
    {
        $code = '';
        $max = strlen(self::ALPHABET) - 1;
        for ($i = 0; $i < $length; $i++) {
            $code .= self::ALPHABET[random_int(0, $max)];
        }
        return $code;
    }

    public static function findByCode(?string $code): ?GiftCard
    {
        $normalised = GiftCard::normalizeCode($code);
        if ($normalised === '' || !self::available()) return null;
        return GiftCard::withoutGlobalScopes()->where('code', $normalised)->first();
    }

    /**
     * Validate without spending (checkout preview).
     * @return array{valid:bool,balance:int,message:string,card:?GiftCard}
     */
    public static function check(?string $code): array
    {
        $card = self::findByCode($code);
        if (!$card) {
            return ['valid' => false, 'balance' => 0, 'message' => 'کارت هدیه‌ای با این کد پیدا نشد.', 'card' => null];
        }
        if ($card->status !== 'active') {
            return ['valid' => false, 'balance' => (int) $card->balance,
                'message' => 'این کارت هدیه '.$card->statusLabel().' است.', 'card' => $card];
        }
        if ($card->expires_at?->isPast()) {
            return ['valid' => false, 'balance' => (int) $card->balance,
                'message' => 'مهلت استفاده از این کارت هدیه تمام شده است.', 'card' => $card];
        }
        if ((int) $card->balance <= 0) {
            return ['valid' => false, 'balance' => 0, 'message' => 'موجودی این کارت هدیه تمام شده است.', 'card' => $card];
        }
        return ['valid' => true, 'balance' => (int) $card->balance,
            'message' => 'کارت هدیه معتبر است.', 'card' => $card];
    }

    /**
     * Spend up to $amount from the card (atomic, idempotent by reference).
     * Returns the redemption; its amount is what was actually taken
     * (min of requested amount and balance).
     *
     * @throws DomainException when the card is missing/unusable
     */
    public static function redeem(string $code, int $amount, ?string $reference = null, ?Order $order = null, ?User $user = null): GiftCardRedemption
    {
        if ($amount <= 0) throw new InvalidArgumentException('مبلغ مصرف کارت هدیه باید مثبت باشد.');
        if (!self::available()) throw new DomainException('کارت هدیه هنوز فعال نشده است (مایگریشن نسخه ۵ اجرا نشده).');
        $normalised = GiftCard::normalizeCode($code);

        return DB::transaction(function () use ($normalised, $amount, $reference, $order, $user): GiftCardRedemption {
            if ($reference !== null && $reference !== '' && Schema::hasTable('gift_card_redemptions')) {
                $existing = GiftCardRedemption::query()->where('reference', $reference)->lockForUpdate()->first();
                if ($existing) return $existing;
            }
            $card = GiftCard::withoutGlobalScopes()->where('code', $normalised)->lockForUpdate()->first();
            if (!$card) throw new DomainException('کارت هدیه‌ای با این کد پیدا نشد.');
            if (!$card->isUsable()) throw new DomainException('این کارت هدیه قابل استفاده نیست ('.$card->statusLabel().').');

            $spend = min($amount, (int) $card->balance);
            $newBalance = (int) $card->balance - $spend;
            $card->forceFill([
                'balance' => $newBalance,
                'status' => $newBalance === 0 ? 'used' : 'active',
                'last_used_at' => now(),
            ])->saveQuietly();

            return GiftCardRedemption::create([
                'gift_card_id' => $card->id,
                'order_id' => $order?->id,
                'user_id' => $user?->id ?? $order?->user_id,
                'amount' => $spend,
                'balance_after' => $newBalance,
                'reference' => $reference ?: null,
            ]);
        });
    }

    /**
     * Return a redemption's amount to the card (cancelled order), exactly
     * once. V6 keeps the redemption row as an audit trail stamped with
     * refunded_at instead of deleting it, so a repeated refund is a no-op.
     */
    public static function refundRedemption(GiftCardRedemption $redemption): bool
    {
        return DB::transaction(function () use ($redemption): bool {
            $row = GiftCardRedemption::query()->lockForUpdate()->find($redemption->id);
            if (!$row || !empty($row->refunded_at)) return false;
            $card = GiftCard::withoutGlobalScopes()->lockForUpdate()->find($row->gift_card_id);
            if (!$card) return false;
            $card->forceFill([
                'balance' => (int) $card->balance + (int) $row->amount,
                'status' => $card->status === 'used' ? 'active' : $card->status,
            ])->saveQuietly();
            if (Schema::hasColumn('gift_card_redemptions', 'refunded_at')) {
                $row->forceFill(['refunded_at' => now()])->saveQuietly();
            } else {
                $row->delete(); // pre-v6 schema fallback
            }
            return true;
        });
    }

    /** Refund every un-refunded redemption recorded for an order, once. */
    public static function refundForOrder(Order $order): int
    {
        if (!self::available() || !Schema::hasTable('gift_card_redemptions')) return 0;
        $total = 0;
        GiftCardRedemption::where('order_id', $order->id)
            ->when(Schema::hasColumn('gift_card_redemptions', 'refunded_at'),
                fn ($q) => $q->whereNull('refunded_at'))
            ->get()->each(function (GiftCardRedemption $row) use (&$total): void {
                if (self::refundRedemption($row)) $total += (int) $row->amount;
            });
        return $total;
    }

    public static function setStatus(GiftCard $card, string $status): GiftCard
    {
        if (!array_key_exists($status, GiftCard::STATUSES)) {
            throw new InvalidArgumentException('وضعیت کارت هدیه نامعتبر است.');
        }
        $card->forceFill(['status' => $status])->saveQuietly();
        return $card->refresh();
    }
}
