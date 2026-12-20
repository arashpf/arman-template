<?php
namespace App\Policies;
use App\Models\AbandonedCart;
use App\Models\User;
/**
 * v6: this resource had NO policy, so Filament allowed every panel user
 * (including authors) to view/edit/delete its records.
 */
class AbandonedCartPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function view(User $user, AbandonedCart $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function update(User $user, AbandonedCart $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model); }
    public function delete(User $user, AbandonedCart $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, AbandonedCart $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, AbandonedCart $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
