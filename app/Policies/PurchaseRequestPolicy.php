<?php
namespace App\Policies;
use App\Models\PurchaseRequest;
use App\Models\User;
/** Arman v7 policy: site-aware (per-site roles + record ownership). */
class PurchaseRequestPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function view(User $user, PurchaseRequest $model): bool
    {
        if ($model->requested_by && (int) $model->requested_by === (int) $user->id) return true;
        return $this->siteAllows($user, ['admin', 'shop_manager'], $model);
    }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function update(User $user, PurchaseRequest $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model); }
    public function delete(User $user, PurchaseRequest $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, PurchaseRequest $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, PurchaseRequest $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
