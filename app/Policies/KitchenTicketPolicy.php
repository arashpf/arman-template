<?php
namespace App\Policies;
use App\Models\KitchenTicket;
use App\Models\User;
/** Arman v7 policy: site-aware (per-site roles + record ownership). */
class KitchenTicketPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager', 'editor'], null); }
    public function view(User $user, KitchenTicket $model): bool
    {
        return $this->siteAllows($user, ['admin', 'shop_manager', 'editor'], $model);
    }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'shop_manager', 'editor'], null); }
    public function update(User $user, KitchenTicket $model): bool { return $this->siteAllows($user, ['admin', 'shop_manager', 'editor'], $model); }
    public function delete(User $user, KitchenTicket $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, KitchenTicket $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, KitchenTicket $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
