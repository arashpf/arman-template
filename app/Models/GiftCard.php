<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Gift card with a spendable balance (partial redemption allowed).
 * Codes are stored normalised (upper-case, dashes removed) and displayed
 * grouped in fours. Balance changes happen only through
 * App\Services\Commerce\GiftCardService, which locks the row.
 */
class GiftCard extends Model
{
    use BelongsToSite;

    public const STATUSES = [
        'active' => 'فعال', 'disabled' => 'غیرفعال',
        'used' => 'تمام‌شده', 'expired' => 'منقضی',
    ];

    protected $fillable = [
        'site_id', 'code', 'initial_amount', 'balance', 'status',
        'purchaser_user_id', 'order_id', 'recipient_name', 'recipient_email',
        'message', 'expires_at', 'last_used_at', 'meta',
    ];
    protected $casts = [
        'site_id' => 'integer', 'initial_amount' => 'integer', 'balance' => 'integer',
        'purchaser_user_id' => 'integer', 'order_id' => 'integer',
        'expires_at' => 'datetime', 'last_used_at' => 'datetime', 'meta' => 'array',
    ];
    /** The code is a bearer secret: keep it out of generic serialisation. */
    protected $hidden = ['code'];

    public function purchaser(): BelongsTo { return $this->belongsTo(User::class, 'purchaser_user_id'); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function redemptions(): HasMany
    {
        return $this->hasMany(GiftCardRedemption::class)->latest('id');
    }

    public function scopeUsable(Builder $query): Builder
    {
        return $query->where('status', 'active')->where('balance', '>', 0)
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** Normalise user input: "abcd-efgh 1234" -> "ABCDEFGH1234". */
    public static function normalizeCode(?string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code) ?? '');
    }

    public function displayCode(): string
    {
        return trim(chunk_split(self::normalizeCode($this->code), 4, '-'), '-');
    }

    public function isUsable(): bool
    {
        return $this->status === 'active' && (int) $this->balance > 0
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function statusLabel(): string
    {
        if ($this->status === 'active' && $this->expires_at?->isPast()) return self::STATUSES['expired'];
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }
}
