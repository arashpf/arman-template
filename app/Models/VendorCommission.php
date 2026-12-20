<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Commission ledger row per order item; unique order_item_id = accrue once. */
class VendorCommission extends Model
{
    use BelongsToSite;
    public const STATUSES=['accrued'=>'ثبت‌شده','partially_settled'=>'تسویه جزئی','paid'=>'تسویه‌شده','reversed'=>'برگشت‌خورده','partially_reversed'=>'برگشت جزئی (بدهی فروشنده)'];
    protected $fillable=['site_id','vendor_id','order_id','order_item_id','payout_id','gross_amount','commission_percent','commission_amount','vendor_amount','status','settled_amount','reversed_amount','clawback_amount'];
    protected $casts=['gross_amount'=>'integer','commission_percent'=>'float','commission_amount'=>'integer','vendor_amount'=>'integer','settled_amount'=>'integer','reversed_amount'=>'integer','clawback_amount'=>'integer'];
    public function vendor(): BelongsTo { return $this->belongsTo(Vendor::class); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function item(): BelongsTo { return $this->belongsTo(OrderItem::class,'order_item_id'); }
    public function payout(): BelongsTo { return $this->belongsTo(VendorPayout::class); }
    public function allocations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(VendorPayoutAllocation::class, 'vendor_commission_id');
    }
    /** Still payable to the vendor from this row (v8 partial settlement). */
    public function outstandingAmount(): int
    {
        return max(0, (int) $this->vendor_amount - (int) ($this->settled_amount ?? 0) - (int) ($this->reversed_amount ?? 0));
    }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? (string)$this->status; }
}
