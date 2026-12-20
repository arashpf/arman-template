<?php
namespace App\Policies;
use App\Models\Doctor;
use App\Models\User;
/** Arman v7 policy: site-aware (per-site roles + record ownership). */
class DoctorPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], null); }
    public function view(User $user, Doctor $model): bool
    {
        return $this->siteAllows($user, ['admin', 'editor'], $model);
    }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], null); }
    public function update(User $user, Doctor $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model); }
    public function delete(User $user, Doctor $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, Doctor $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, Doctor $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
