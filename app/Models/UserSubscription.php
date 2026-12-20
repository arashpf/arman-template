<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** A user's subscription period. Mutate only via SubscriptionService. */
class UserSubscription extends Model
{
    use BelongsToSite;
    public const STATUSES=['trialing'=>'دوره آزمایشی','active'=>'فعال','past_due'=>'سررسید گذشته (دوره ارفاقی)','cancelled'=>'لغوشده','expired'=>'منقضی'];
    protected $fillable=['site_id','user_id','plan_id','order_id','status','starts_at','current_period_end','cancel_at_period_end','cancelled_at','reminder_sent_at','auto_renew','payment_gateway','payment_token','charge_attempts','next_charge_at','grace_ends_at','last_charge_at','last_charge_error'];
    protected $casts=['starts_at'=>'datetime','current_period_end'=>'datetime','cancel_at_period_end'=>'boolean','cancelled_at'=>'datetime','reminder_sent_at'=>'datetime','auto_renew'=>'boolean','payment_token'=>'encrypted','charge_attempts'=>'integer','next_charge_at'=>'datetime','grace_ends_at'=>'datetime','last_charge_at'=>'datetime'];
    /** Gateway token is a credential: never serialize it. */
    protected $hidden=['payment_token'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function plan(): BelongsTo { return $this->belongsTo(SubscriptionPlan::class,'plan_id'); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function chargeAttempts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SubscriptionChargeAttempt::class)->latest('id');
    }
    public function hasPaymentToken(): bool { return filled($this->payment_token); }
    public function isUsable(): bool
    {
        if (in_array($this->status,['trialing','active'],true)) {
            return $this->current_period_end===null || $this->current_period_end->isFuture();
        }
        // V8 grace period: a failed renewal keeps access until grace ends.
        return $this->status==='past_due' && $this->grace_ends_at!==null && $this->grace_ends_at->isFuture();
    }
    public function scopeUsable(Builder $q): Builder
    {
        return $q->where(fn ($w) => $w
            ->where(fn ($a) => $a->whereIn('status',['trialing','active'])
                ->where(fn ($b) => $b->whereNull('current_period_end')->orWhere('current_period_end','>',now())))
            ->orWhere(fn ($a) => $a->where('status','past_due')->where('grace_ends_at','>',now())));
    }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? (string)$this->status; }
}
