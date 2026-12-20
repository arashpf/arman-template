<?php
namespace App\Policies;
use App\Models\Experiment;
use App\Models\User;
/** Arman v8 policy: site-aware (per-site roles + record ownership). */
class ExperimentPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function view(User $user, Experiment $model): bool
    {
        return $this->siteAllows($user, ['admin', 'shop_manager'], $model);
    }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function update(User $user, Experiment $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model); }
    public function delete(User $user, Experiment $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, Experiment $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, Experiment $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
