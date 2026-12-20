<?php
namespace App\Policies;
use App\Models\PageView;
use App\Models\User;
/**
 * v6: this resource had NO policy, so Filament allowed every panel user
 * (including authors) to view/edit/delete its records.
 */
class PageViewPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin'], null, strictAdmin: true); }
    public function view(User $user, PageView $model): bool { return $this->siteAllows($user, ['admin'], $model, strictAdmin: true); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin'], null, strictAdmin: true); }
    public function update(User $user, PageView $model): bool { return $this->siteAllows($user, ['admin'], $model, strictAdmin: true); }
    public function delete(User $user, PageView $model): bool { return $this->siteAllows($user, ['admin'], $model, strictAdmin: true); }
    public function restore(User $user, PageView $model): bool { return $this->siteAllows($user, ['admin'], $model, strictAdmin: true); }
    public function forceDelete(User $user, PageView $model): bool { return $this->siteAllows($user, ['admin'], $model, strictAdmin: true); }
}
