<?php
namespace App\Policies;
use App\Models\ActivityLog;
use App\Models\User;
class ActivityLogPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function view(User $user, ActivityLog $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function update(User $user, ActivityLog $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function delete(User $user, ActivityLog $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function restore(User $user, ActivityLog $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function forceDelete(User $user, ActivityLog $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
}
