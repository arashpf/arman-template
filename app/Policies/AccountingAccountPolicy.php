<?php
namespace App\Policies;
use App\Models\AccountingAccount;
use App\Models\User;
/** Arman v8 policy: site-aware (per-site roles + record ownership). */
class AccountingAccountPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function view(User $user, AccountingAccount $model): bool
    {
        return $this->siteAllows($user, ['admin', 'shop_manager'], $model);
    }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function update(User $user, AccountingAccount $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model); }
    public function delete(User $user, AccountingAccount $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, AccountingAccount $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, AccountingAccount $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
