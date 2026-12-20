<?php
namespace App\Policies;
use App\Models\UserSubscription;
use App\Models\User;
/** Arman v7 policy: site-aware (per-site roles + record ownership). */
class UserSubscriptionPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function view(User $user, UserSubscription $model): bool
    {
        if ($model->user_id && (int) $model->user_id === (int) $user->id) return true;
        return $this->siteAllows($user, ['admin', 'shop_manager'], $model);
    }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function update(User $user, UserSubscription $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model); }
    public function delete(User $user, UserSubscription $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, UserSubscription $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, UserSubscription $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
