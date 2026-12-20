<?php
namespace App\Policies;
use App\Models\ExperimentEvent;
use App\Models\User;
/** Arman v8 policy: site-aware (per-site roles + record ownership). */
class ExperimentEventPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function view(User $user, ExperimentEvent $model): bool
    {
        return $this->siteAllows($user, ['admin', 'shop_manager'], $model);
    }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function update(User $user, ExperimentEvent $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model); }
    public function delete(User $user, ExperimentEvent $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, ExperimentEvent $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, ExperimentEvent $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
