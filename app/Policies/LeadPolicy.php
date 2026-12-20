<?php
namespace App\Policies;
use App\Models\Lead;
use App\Models\User;
class LeadPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model ?? null); }
    public function view(User $user, Lead $model): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model ?? null); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model ?? null); }
    public function update(User $user, Lead $model): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model ?? null); }
    public function delete(User $user, Lead $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
    public function restore(User $user, Lead $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
    public function forceDelete(User $user, Lead $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
}
