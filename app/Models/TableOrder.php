<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** Arman v5 growth layer model. */
class TableOrder extends Model
{
    use BelongsToSite;
    public const STATUSES=['new'=>'جدید','preparing'=>'در حال آماده‌سازی','ready'=>'آماده','served'=>'سرو شد','cancelled'=>'لغوشده'];
    public const PAYMENT_STATUSES = ['unpaid'=>'پرداخت‌نشده','pending_review'=>'در انتظار بررسی رسید','paid'=>'پرداخت‌شده','refunded'=>'بازپرداخت‌شده','cash'=>'پرداخت نقدی سر میز'];
    protected $fillable = ['site_id','restaurant_table_id','number','customer_name','phone','status','total','note','access_token','payment_status','payment_method','paid_amount','order_id','preparing_at','ready_at','served_at'];
    protected $casts = ['total'=>'integer','paid_amount'=>'integer','preparing_at'=>'datetime','ready_at'=>'datetime','served_at'=>'datetime'];
    protected $hidden = ['access_token'];
    protected static function booted(): void
    {
        static::creating(function (TableOrder $o): void {
            if (empty($o->number)) $o->number = 'T'.now()->format('ymd').'-'.strtoupper(\Illuminate\Support\Str::random(6));
            if (empty($o->access_token) && \Illuminate\Support\Facades\Schema::hasColumn('table_orders','access_token')) $o->access_token = \Illuminate\Support\Str::random(48);
        });
    }
    public function table(): BelongsTo { return $this->belongsTo(RestaurantTable::class,'restaurant_table_id'); }
    public function items(): HasMany { return $this->hasMany(TableOrderItem::class); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? (string)$this->status; }
    public function paymentStatusLabel(): string { return self::PAYMENT_STATUSES[$this->payment_status ?? 'unpaid'] ?? (string) $this->payment_status; }
    public function isPaid(): bool { return in_array($this->payment_status ?? 'unpaid', ['paid','cash'], true); }
    public function balanceDue(): int { return $this->isPaid() ? 0 : max(0, (int) $this->total - (int) ($this->paid_amount ?? 0)); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}
