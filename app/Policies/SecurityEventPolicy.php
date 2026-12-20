<?php
namespace App\Policies;
use App\Models\SecurityEvent;
use App\Models\User;
/** Arman v7 policy: site-aware (per-site roles + record ownership). */
class SecurityEventPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin'], null, true); }
    public function view(User $user, SecurityEvent $model): bool
    {
        return $this->siteAllows($user, ['admin'], $model, true);
    }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin'], null, true); }
    public function update(User $user, SecurityEvent $model): bool { return $this->siteAllows($user, ['admin'], $model, true); }
    public function delete(User $user, SecurityEvent $model): bool { return $this->siteAllows($user, ['admin'], $model, true); }
    public function restore(User $user, SecurityEvent $model): bool { return $this->siteAllows($user, ['admin'], $model, true); }
    public function forceDelete(User $user, SecurityEvent $model): bool { return $this->siteAllows($user, ['admin'], $model, true); }
}
