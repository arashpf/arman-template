<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/**
 * One recorded coupon redemption. Unique per (coupon, order) so replayed
 * payment callbacks / confirmations never consume a coupon twice, and the
 * per-user limit can be checked for guests by email/phone as well.
 */
class CouponUsage extends Model
{
    protected $fillable = [
        'coupon_id','order_id','user_id','site_id','email','phone','discount_amount',
    ];
    protected $casts = [
        'coupon_id'=>'integer','order_id'=>'integer','user_id'=>'integer',
        'site_id'=>'integer','discount_amount'=>'integer',
    ];

    public function coupon(): BelongsTo { return $this->belongsTo(Coupon::class); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
