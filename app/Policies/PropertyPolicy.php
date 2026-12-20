<?php
namespace App\Policies;
use App\Models\Property;
use App\Models\User;
/** Arman v7 policy: site-aware (per-site roles + record ownership). */
class PropertyPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], null); }
    public function view(User $user, Property $model): bool
    {
        return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model);
    }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], null); }
    public function update(User $user, Property $model): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model); }
    public function delete(User $user, Property $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, Property $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, Property $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
