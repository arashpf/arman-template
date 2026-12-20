<?php
namespace App\Policies;
use App\Models\Coupon;
use App\Models\User;
class CouponPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model ?? null); }
    public function view(User $user, Coupon $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model ?? null); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model ?? null); }
    public function update(User $user, Coupon $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model ?? null); }
    public function delete(User $user, Coupon $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model ?? null); }
    public function restore(User $user, Coupon $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model ?? null); }
    public function forceDelete(User $user, Coupon $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
}
