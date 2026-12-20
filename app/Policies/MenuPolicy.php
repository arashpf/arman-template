<?php
namespace App\Policies;
use App\Models\Menu;
use App\Models\User;
class MenuPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function view(User $user, Menu $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function update(User $user, Menu $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function delete(User $user, Menu $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
    public function restore(User $user, Menu $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
    public function forceDelete(User $user, Menu $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
}
