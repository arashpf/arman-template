<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
class Coupon extends Model
{
    use BelongsToSite;
    protected $fillable = [
        'site_id','code','type','value','min_total','max_discount','max_uses',
        'usage_limit_per_user','used_count','starts_at','expires_at','is_active',
    ];
    protected $casts = [
        'site_id'=>'integer','value'=>'integer','min_total'=>'integer',
        'max_discount'=>'integer','max_uses'=>'integer',
        'usage_limit_per_user'=>'integer','used_count'=>'integer',
        'starts_at'=>'datetime','expires_at'=>'datetime','is_active'=>'boolean',
    ];

    public function usages(): HasMany { return $this->hasMany(CouponUsage::class); }

    /** How many times this identity already redeemed the coupon. */
    public function usageCountFor(?User $user = null, ?string $email = null, ?string $phone = null): int
    {
        if (!Schema::hasTable('coupon_usages')) return 0;
        if (!$user && !$email && !$phone) return 0;
        return $this->usages()
            ->where(function ($query) use ($user, $email, $phone): void {
                if ($user) $query->orWhere('user_id', $user->id);
                if ($email) $query->orWhere('email', mb_strtolower(trim($email)));
                if ($phone) $query->orWhere('phone', trim($phone));
            })
            ->count();
    }

    public function isUsableFor(
        int $subtotal,
        ?User $user = null,
        ?string $email = null,
        ?string $phone = null,
    ): bool {
        if (!$this->is_active) return false;
        if ($this->starts_at && $this->starts_at->isFuture()) return false;
        if ($this->expires_at && $this->expires_at->isPast()) return false;
        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) return false;
        if ($subtotal < (int) $this->min_total) return false;
        if ($this->usage_limit_per_user !== null
            && $this->usageCountFor($user, $email, $phone) >= $this->usage_limit_per_user) {
            return false;
        }
        return true;
    }

    public function discountFor(
        int $subtotal,
        ?User $user = null,
        ?string $email = null,
        ?string $phone = null,
    ): int {
        if (!$this->isUsableFor($subtotal, $user, $email, $phone)) return 0;
        $discount = $this->type === 'percent'
            ? (int) floor($subtotal * min(100, max(0, $this->value)) / 100)
            : (int) $this->value;
        if ($this->max_discount !== null) $discount = min($discount, (int) $this->max_discount);
        return max(0, min($discount, $subtotal));
    }

    /**
     * Record a redemption for an order exactly once (unique coupon+order).
     * Returns true when this call consumed the coupon.
     */
    public function recordUsage(Order $order): bool
    {
        if (!Schema::hasTable('coupon_usages')) {
            $this->increment('used_count');
            return true;
        }
        $usage = CouponUsage::firstOrCreate(
            ['coupon_id' => $this->id, 'order_id' => $order->id],
            [
                'user_id' => $order->user_id,
                'site_id' => $order->site_id ?? $this->site_id,
                'email' => $order->customer_email ? mb_strtolower(trim($order->customer_email)) : null,
                'phone' => $order->customer_phone ? trim($order->customer_phone) : null,
                'discount_amount' => (int) $order->discount_total,
            ]
        );
        if (!$usage->wasRecentlyCreated) return false;
        $this->increment('used_count');
        return true;
    }

    /** Reverse a redemption (order cancelled/refunded before fulfilment). */
    public function reverseUsage(Order $order): bool
    {
        if (!Schema::hasTable('coupon_usages')) return false;
        $deleted = CouponUsage::where('coupon_id', $this->id)
            ->where('order_id', $order->id)->delete();
        if ($deleted > 0 && $this->used_count > 0) $this->decrement('used_count');
        return $deleted > 0;
    }
}
