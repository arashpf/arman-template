<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Audit trail of order status changes (checkout, payment, admin, ...). */
class OrderStatusHistory extends Model
{
    protected $fillable = ['order_id','from_status','to_status','note','user_id'];
    protected $casts = ['order_id'=>'integer','user_id'=>'integer'];

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function fromLabel(): ?string
    {
        return $this->from_status ? (Order::statuses()[$this->from_status] ?? $this->from_status) : null;
    }

    public function toLabel(): string
    {
        return Order::statuses()[$this->to_status] ?? (string) $this->to_status;
    }
}
