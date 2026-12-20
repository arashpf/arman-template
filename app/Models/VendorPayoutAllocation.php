<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** How much of one payout settled one commission row (v8 partial settlement). */
class VendorPayoutAllocation extends Model
{
    use BelongsToSite;
    protected $fillable = ['site_id','vendor_payout_id','vendor_commission_id','amount'];
    protected $casts = ['amount'=>'integer'];
    public function payout(): BelongsTo { return $this->belongsTo(VendorPayout::class, 'vendor_payout_id'); }
    public function commission(): BelongsTo { return $this->belongsTo(VendorCommission::class, 'vendor_commission_id'); }
}
