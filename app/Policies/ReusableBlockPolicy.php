<?php
namespace App\Policies;
use App\Models\ReusableBlock;
use App\Models\User;
class ReusableBlockPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor', 'author'], $model ?? null); }
    public function view(User $user, ReusableBlock $model): bool { return $this->siteAllows($user, ['admin', 'editor', 'author'], $model ?? null); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor', 'author'], $model ?? null); }
    public function update(User $user, ReusableBlock $model): bool { return $this->siteAllows($user, ['admin', 'editor', 'author'], $model ?? null); }
    public function delete(User $user, ReusableBlock $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
    public function restore(User $user, ReusableBlock $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
    public function forceDelete(User $user, ReusableBlock $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
}
