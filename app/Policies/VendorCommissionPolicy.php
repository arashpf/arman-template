<?php
namespace App\Policies;
use App\Models\VendorCommission;
use App\Models\User;
/** Arman v7 policy: site-aware (per-site roles + record ownership). */
class VendorCommissionPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function view(User $user, VendorCommission $model): bool
    {
        return $this->siteAllows($user, ['admin', 'shop_manager'], $model);
    }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function update(User $user, VendorCommission $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model); }
    public function delete(User $user, VendorCommission $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, VendorCommission $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, VendorCommission $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
