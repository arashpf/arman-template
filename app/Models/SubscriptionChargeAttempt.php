<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** One recurring-charge attempt (v8). Never stores card data. */
class SubscriptionChargeAttempt extends Model
{
    use BelongsToSite;
    public const STATUSES = ['scheduled'=>'زمان‌بندی‌شده','processing'=>'در حال پردازش','succeeded'=>'موفق','failed'=>'ناموفق','manual_required'=>'نیازمند پرداخت دستی','cancelled'=>'لغوشده'];
    protected $fillable = ['site_id','user_subscription_id','amount','status','gateway','gateway_reference','attempt_number','scheduled_at','attempted_at','error','idempotency_key'];
    protected $casts = ['amount'=>'integer','attempt_number'=>'integer','scheduled_at'=>'datetime','attempted_at'=>'datetime'];
    protected $hidden = ['idempotency_key'];
    public function subscription(): BelongsTo { return $this->belongsTo(UserSubscription::class, 'user_subscription_id'); }
}
