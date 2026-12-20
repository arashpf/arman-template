<?php
namespace App\Policies;
use App\Models\MediaFolder;
use App\Models\User;
class MediaFolderPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function view(User $user, MediaFolder $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function update(User $user, MediaFolder $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function delete(User $user, MediaFolder $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function restore(User $user, MediaFolder $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function forceDelete(User $user, MediaFolder $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
}
