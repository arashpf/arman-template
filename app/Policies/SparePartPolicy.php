<?php
namespace App\Policies;
use App\Models\SparePart;
use App\Models\User;
/** Arman v7 policy: site-aware (per-site roles + record ownership). */
class SparePartPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function view(User $user, SparePart $model): bool
    {
        return $this->siteAllows($user, ['admin', 'shop_manager'], $model);
    }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function update(User $user, SparePart $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model); }
    public function delete(User $user, SparePart $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, SparePart $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, SparePart $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
