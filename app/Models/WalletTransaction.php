<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One wallet movement. Amount is always positive; `type` (credit|debit)
 * gives the sign. Rows are written only by App\Services\Commerce\WalletService
 * inside a DB transaction that also updates users.wallet_balance, so the
 * ledger and the cached balance never drift apart. Treat rows as immutable.
 */
class WalletTransaction extends Model
{
    use BelongsToSite;

    public const TYPES = ['credit' => 'شارژ / افزایش', 'debit' => 'برداشت / پرداخت'];

    protected $fillable = [
        'site_id', 'user_id', 'order_id', 'type', 'amount', 'balance_after',
        'reference', 'description', 'meta',
    ];
    protected $casts = [
        'site_id' => 'integer', 'user_id' => 'integer', 'order_id' => 'integer',
        'amount' => 'integer', 'balance_after' => 'integer', 'meta' => 'array',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }

    public function signedAmount(): int
    {
        return $this->type === 'debit' ? -(int) $this->amount : (int) $this->amount;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? (string) $this->type;
    }
}
