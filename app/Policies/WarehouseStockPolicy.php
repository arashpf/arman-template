<?php
namespace App\Policies;
use App\Models\WarehouseStock;
use App\Models\User;
/** Arman v8 policy: site-aware (per-site roles + record ownership). */
class WarehouseStockPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function view(User $user, WarehouseStock $model): bool
    {
        return $this->siteAllows($user, ['admin', 'shop_manager'], $model);
    }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function update(User $user, WarehouseStock $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model); }
    public function delete(User $user, WarehouseStock $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, WarehouseStock $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, WarehouseStock $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
