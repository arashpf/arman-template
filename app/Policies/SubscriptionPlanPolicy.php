<?php
namespace App\Policies;
use App\Models\SubscriptionPlan;
use App\Models\User;
/** Arman v7 policy: site-aware (per-site roles + record ownership). */
class SubscriptionPlanPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function view(User $user, SubscriptionPlan $model): bool
    {
        return $this->siteAllows($user, ['admin', 'shop_manager'], $model);
    }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function update(User $user, SubscriptionPlan $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model); }
    public function delete(User $user, SubscriptionPlan $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, SubscriptionPlan $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, SubscriptionPlan $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
