<?php
namespace App\Policies;
use App\Models\ContactMessage;
use App\Models\User;
class ContactMessagePolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model ?? null); }
    public function view(User $user, ContactMessage $model): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model ?? null); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model ?? null); }
    public function update(User $user, ContactMessage $model): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model ?? null); }
    public function delete(User $user, ContactMessage $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function restore(User $user, ContactMessage $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function forceDelete(User $user, ContactMessage $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
}
