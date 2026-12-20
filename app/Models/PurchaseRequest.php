<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class PurchaseRequest extends Model
{
    use BelongsToSite;
    public const STATUSES=['draft'=>'پیش‌نویس','pending'=>'در انتظار تأیید','approved'=>'تأییدشده','rejected'=>'ردشده','ordered'=>'سفارش‌داده‌شده','received'=>'دریافت‌شده','cancelled'=>'لغوشده'];
    protected $fillable=['site_id','warehouse_id','supplier_id','requested_by','approved_by','title','items','estimated_total','status','needed_at','note','approved_at'];
    protected $casts=['items'=>'array','estimated_total'=>'integer','needed_at'=>'date','approved_at'=>'datetime'];
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class,'requested_by'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class,'approved_by'); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? (string)$this->status; }
}
