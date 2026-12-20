<?php
namespace App\Policies;
use App\Models\LeadStage;
use App\Models\User;
/**
 * v6: this resource had NO policy, so Filament allowed every panel user
 * (including authors) to view/edit/delete its records.
 */
class LeadStagePolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], null); }
    public function view(User $user, LeadStage $model): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], null); }
    public function update(User $user, LeadStage $model): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model); }
    public function delete(User $user, LeadStage $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, LeadStage $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, LeadStage $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
