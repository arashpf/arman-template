<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/**
 * A single payment attempt/record against an order.
 * gateway: zibal | offline | cod | manual (the channel money moved through;
 * the customer-facing method lives on Order::$payment_method and in payload).
 * status: pending | pending_review (offline receipt uploaded) | paid |
 *         approved | failed | rejected | refunded
 */
class Payment extends Model
{
    public const STATUSES = [
        'pending'=>'در انتظار پرداخت',
        'pending_review'=>'در انتظار بررسی رسید',
        'paid'=>'پرداخت‌شده',
        'approved'=>'تأییدشده',
        'failed'=>'ناموفق',
        'rejected'=>'ردشده',
        'refunded'=>'بازپرداخت‌شده',
    ];
    /** Statuses that count towards Order::$paid_amount. */
    public const CONFIRMED_STATUSES = ['paid','approved'];

    protected $fillable = [
        'order_id','site_id','gateway','amount','status','authority','ref_id',
        'receipt_path','payload','idempotency_key','verified_at','refunded_at',
    ];
    protected $casts = [
        'order_id'=>'integer','site_id'=>'integer','amount'=>'integer','payload'=>'array',
        'verified_at'=>'datetime','refunded_at'=>'datetime',
    ];
    /** Receipt paths are private storage locations; never serialize them. */
    protected $hidden = ['receipt_path','idempotency_key'];

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }

    public function scopeConfirmed(Builder $query): Builder
    {
        return $query->whereIn('status', self::CONFIRMED_STATUSES);
    }

    public function isConfirmed(): bool
    {
        return in_array($this->status, self::CONFIRMED_STATUSES, true);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }
}
