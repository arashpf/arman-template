<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/**
 * Snapshot of a non-empty cart whose owner left an email/phone (mini-cart
 * capture or checkout). One open row per site+email/phone; recovered_at is
 * set when an order is placed with the same contact.
 */
class AbandonedCart extends Model
{
    use BelongsToSite;
    protected $fillable = [
        'site_id','user_id','email','phone','name','items','total',
        'coupon_code','shipping_method_id','meta','recovered_at','order_id',
        'last_activity_at',
    ];
    protected $casts = [
        'site_id'=>'integer','user_id'=>'integer','items'=>'array',
        'total'=>'integer','shipping_method_id'=>'integer','meta'=>'array',
        'recovered_at'=>'datetime','order_id'=>'integer',
        'last_activity_at'=>'datetime',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('recovered_at');
    }

    public function scopeRecovered(Builder $query): Builder
    {
        return $query->whereNotNull('recovered_at');
    }
}
