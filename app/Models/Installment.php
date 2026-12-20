<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** One scheduled installment of an order paid with the installments method. */
class Installment extends Model
{
    public const STATUSES = [
        'pending'=>'در انتظار پرداخت','partial'=>'پرداخت جزئی','paid'=>'پرداخت‌شده',
        'overdue'=>'سررسید گذشته','cancelled'=>'لغوشده',
    ];
    protected $fillable = [
        'order_id','sequence','amount','paid_amount','due_date','status',
        'paid_at','payment_id','note',
    ];
    protected $casts = [
        'order_id'=>'integer','sequence'=>'integer','amount'=>'integer',
        'paid_amount'=>'integer','due_date'=>'date','paid_at'=>'datetime',
        'payment_id'=>'integer',
    ];

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function payment(): BelongsTo { return $this->belongsTo(Payment::class); }

    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->whereIn('status', ['pending','partial','overdue'])
            ->orderBy('due_date')->orderBy('sequence');
    }

    public function balanceDue(): int
    {
        return max(0, (int) $this->amount - (int) $this->paid_amount);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid' || $this->balanceDue() === 0;
    }

    public function isOverdue(): bool
    {
        return !$this->isPaid() && $this->due_date !== null
            && $this->due_date->copy()->endOfDay()->isPast();
    }

    public function statusLabel(): string
    {
        if ($this->isOverdue() && $this->status === 'pending') return self::STATUSES['overdue'];
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }
}
