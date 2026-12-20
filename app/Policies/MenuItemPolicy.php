<?php
namespace App\Policies;
use App\Models\MenuItem;
use App\Models\User;
class MenuItemPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function view(User $user, MenuItem $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function update(User $user, MenuItem $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function delete(User $user, MenuItem $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function restore(User $user, MenuItem $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function forceDelete(User $user, MenuItem $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
}
