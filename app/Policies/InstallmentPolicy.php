<?php
namespace App\Policies;
use App\Models\Installment;
use App\Models\User;
/**
 * v6: this resource had NO policy, so Filament allowed every panel user
 * (including authors) to view/edit/delete its records.
 */
class InstallmentPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function view(User $user, Installment $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function update(User $user, Installment $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model); }
    public function delete(User $user, Installment $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, Installment $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, Installment $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
