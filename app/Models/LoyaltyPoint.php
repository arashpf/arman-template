<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One loyalty-points movement. `points` is signed (earn/adjust/refund
 * positive, redeem/expire negative). Written only by
 * App\Services\Commerce\LoyaltyService inside a DB transaction that also
 * updates users.loyalty_points_balance. Treat rows as immutable.
 */
class LoyaltyPoint extends Model
{
    use BelongsToSite;

    public const TYPES = [
        'earn' => 'کسب از خرید', 'redeem' => 'خرج در سفارش',
        'adjust' => 'اصلاح دستی مدیر', 'expire' => 'انقضا', 'refund' => 'برگشت سفارش',
    ];

    protected $fillable = [
        'site_id', 'user_id', 'order_id', 'type', 'points', 'balance_after',
        'reference', 'expires_at', 'description', 'meta', 'remaining_points', 'expired_at',
    ];
    protected $casts = [
        'site_id' => 'integer', 'user_id' => 'integer', 'order_id' => 'integer',
        'points' => 'integer', 'balance_after' => 'integer',
        'expires_at' => 'datetime', 'meta' => 'array',
        'remaining_points' => 'integer', 'expired_at' => 'datetime',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? (string) $this->type;
    }
}
