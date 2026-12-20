<?php
namespace App\Policies;
use App\Models\PropertyViewingRequest;
use App\Models\User;
/** Arman v7 policy: site-aware (per-site roles + record ownership). */
class PropertyViewingRequestPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], null); }
    public function view(User $user, PropertyViewingRequest $model): bool
    {
        if ($model->user_id && (int) $model->user_id === (int) $user->id) return true;
        return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model);
    }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], null); }
    public function update(User $user, PropertyViewingRequest $model): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model); }
    public function delete(User $user, PropertyViewingRequest $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, PropertyViewingRequest $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, PropertyViewingRequest $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
