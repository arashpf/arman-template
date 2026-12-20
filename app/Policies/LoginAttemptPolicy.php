<?php
namespace App\Policies;
use App\Models\LoginAttempt;
use App\Models\User;
class LoginAttemptPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function view(User $user, LoginAttempt $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function update(User $user, LoginAttempt $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function delete(User $user, LoginAttempt $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function restore(User $user, LoginAttempt $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function forceDelete(User $user, LoginAttempt $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
}
