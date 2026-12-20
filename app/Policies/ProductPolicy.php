<?php
namespace App\Policies;
use App\Models\Product;
use App\Models\User;
class ProductPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model ?? null); }
    public function view(User $user, Product $model): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model ?? null); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model ?? null); }
    public function update(User $user, Product $model): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model ?? null); }
    public function delete(User $user, Product $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
    public function restore(User $user, Product $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
    public function forceDelete(User $user, Product $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
}
