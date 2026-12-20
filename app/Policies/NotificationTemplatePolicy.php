<?php
namespace App\Policies;
use App\Models\NotificationTemplate;
use App\Models\User;
/** Arman v8 policy: site-aware (per-site roles + record ownership). */
class NotificationTemplatePolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function view(User $user, NotificationTemplate $model): bool
    {
        return $this->siteAllows($user, ['admin', 'shop_manager'], $model);
    }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], null); }
    public function update(User $user, NotificationTemplate $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager'], $model); }
    public function delete(User $user, NotificationTemplate $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, NotificationTemplate $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, NotificationTemplate $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
