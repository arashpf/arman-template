<?php
namespace App\Policies;
use App\Models\MedicalRecord;
use App\Models\User;
/** Arman v7 policy: site-aware (per-site roles + record ownership). */
class MedicalRecordPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin'], null); }
    public function view(User $user, MedicalRecord $model): bool
    {
        return $this->siteAllows($user, ['admin'], $model);
    }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin'], null); }
    public function update(User $user, MedicalRecord $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function delete(User $user, MedicalRecord $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, MedicalRecord $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, MedicalRecord $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
