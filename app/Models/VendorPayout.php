<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** Vendor settlement request/payment. Mutate only via VendorService. */
class VendorPayout extends Model
{
    use BelongsToSite;
    public const STATUSES=['requested'=>'درخواست‌شده','approved'=>'تأییدشده','paid'=>'پرداخت‌شده','rejected'=>'ردشده'];
    protected $fillable=['site_id','vendor_id','requested_by','amount','status','reference','note','idempotency_key','paid_at'];
    protected $casts=['amount'=>'integer','paid_at'=>'datetime'];
    protected $hidden=['idempotency_key'];
    public function vendor(): BelongsTo { return $this->belongsTo(Vendor::class); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class,'requested_by'); }
    public function commissions(): HasMany { return $this->hasMany(VendorCommission::class,'payout_id'); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? (string)$this->status; }
}
