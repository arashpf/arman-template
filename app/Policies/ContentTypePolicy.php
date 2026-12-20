<?php
namespace App\Policies;
use App\Models\ContentType;
use App\Models\User;
class ContentTypePolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function view(User $user, ContentType $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function update(User $user, ContentType $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function delete(User $user, ContentType $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
    public function restore(User $user, ContentType $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
    public function forceDelete(User $user, ContentType $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
}
