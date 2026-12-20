<?php
namespace App\Policies;
use App\Models\AccountingEntry;
use App\Models\User;
/** Arman v8 policy: site-aware (per-site roles + record ownership). */
class AccountingEntryPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function view(User $user, AccountingEntry $model): bool
    {
        return $this->siteAllows($user, ['admin', 'shop_manager'], $model);
    }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function update(User $user, AccountingEntry $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model); }
    public function delete(User $user, AccountingEntry $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, AccountingEntry $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, AccountingEntry $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
