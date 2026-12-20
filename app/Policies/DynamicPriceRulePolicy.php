<?php
namespace App\Policies;
use App\Models\DynamicPriceRule;
use App\Models\User;
/** Arman v7 policy: site-aware (per-site roles + record ownership). */
class DynamicPriceRulePolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function view(User $user, DynamicPriceRule $model): bool
    {
        return $this->siteAllows($user, ['admin', 'shop_manager'], $model);
    }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function update(User $user, DynamicPriceRule $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model); }
    public function delete(User $user, DynamicPriceRule $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, DynamicPriceRule $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, DynamicPriceRule $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
