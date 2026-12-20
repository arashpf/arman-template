<?php
namespace App\Policies;
use App\Models\Redirect;
use App\Models\User;
class RedirectPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function view(User $user, Redirect $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function update(User $user, Redirect $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function delete(User $user, Redirect $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function restore(User $user, Redirect $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function forceDelete(User $user, Redirect $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
}
