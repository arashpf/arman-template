<?php
namespace App\Policies;
use App\Models\Setting;
use App\Models\User;
/**
 * v6: this resource had NO policy, so Filament allowed every panel user
 * (including authors) to view/edit/delete its records.
 */
class SettingPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin'], null, strictAdmin: true); }
    public function view(User $user, Setting $model): bool { return $this->siteAllows($user, ['admin'], $model, strictAdmin: true); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin'], null, strictAdmin: true); }
    public function update(User $user, Setting $model): bool { return $this->siteAllows($user, ['admin'], $model, strictAdmin: true); }
    public function delete(User $user, Setting $model): bool { return $this->siteAllows($user, ['admin'], $model, strictAdmin: true); }
    public function restore(User $user, Setting $model): bool { return $this->siteAllows($user, ['admin'], $model, strictAdmin: true); }
    public function forceDelete(User $user, Setting $model): bool { return $this->siteAllows($user, ['admin'], $model, strictAdmin: true); }
}
