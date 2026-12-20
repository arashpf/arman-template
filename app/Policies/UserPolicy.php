<?php
namespace App\Policies;
use App\Models\User;
class UserPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function view(User $user, User $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function update(User $user, User $model): bool { return $this->siteAllows($user, ['admin'], $model, strictAdmin: true) && (!$model->isSuperAdmin() || $user->isSuperAdmin()); }
    public function delete(User $user, User $model): bool { return $this->siteAllows($user, ['admin'], $model, strictAdmin: true) && $user->isNot($model) && (!$model->isSuperAdmin() || $user->isSuperAdmin()); }
    public function restore(User $user, User $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function forceDelete(User $user, User $model): bool { return $this->siteAllows($user, ['admin'], $model, strictAdmin: true) && $user->isNot($model) && (!$model->isSuperAdmin() || $user->isSuperAdmin()); }
}
