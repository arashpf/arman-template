<?php
namespace App\Policies;
use App\Models\Page;
use App\Models\User;
class PagePolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function view(User $user, Page $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function update(User $user, Page $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function delete(User $user, Page $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function restore(User $user, Page $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function forceDelete(User $user, Page $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
}
