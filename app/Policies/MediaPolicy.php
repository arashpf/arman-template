<?php
namespace App\Policies;
use App\Models\Media;
use App\Models\User;
class MediaPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor', 'author', 'shop_manager'], $model ?? null); }
    public function view(User $user, Media $model): bool { return $this->siteAllows($user, ['admin', 'editor', 'author', 'shop_manager'], $model ?? null); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor', 'author', 'shop_manager'], $model ?? null); }
    public function update(User $user, Media $model): bool { return $this->siteAllows($user, ['admin', 'editor', 'author', 'shop_manager'], $model ?? null); }
    public function delete(User $user, Media $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function restore(User $user, Media $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function forceDelete(User $user, Media $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
}
