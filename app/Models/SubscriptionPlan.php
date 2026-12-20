<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** Arman v7 recurring subscription plan (interval in days). */
class SubscriptionPlan extends Model
{
    use BelongsToSite, HasUniqueSlug, HasFactory;
    // HasUniqueSlug reads title|name; plans use name.
    protected $fillable=['site_id','name','slug','description','price','interval_days','trial_days','features','is_active','sort_order'];
    protected $casts=['price'=>'integer','interval_days'=>'integer','trial_days'=>'integer','features'=>'array','is_active'=>'boolean','sort_order'=>'integer'];
    public function subscriptions(): HasMany { return $this->hasMany(UserSubscription::class,'plan_id'); }
    public function scopeActive(Builder $q): Builder { return $q->where('is_active',true)->orderBy('sort_order')->orderBy('id'); }
    public function getRouteKeyName(): string { return 'slug'; }
}
