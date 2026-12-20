<?php
namespace App\Policies;
use App\Models\Order;
use App\Models\User;
class OrderPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model ?? null); }
    public function view(User $user, Order $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model ?? null); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model ?? null); }
    public function update(User $user, Order $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model ?? null); }
    public function delete(User $user, Order $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
    public function restore(User $user, Order $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
    public function forceDelete(User $user, Order $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
}
