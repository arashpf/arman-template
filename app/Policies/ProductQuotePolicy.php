<?php
namespace App\Policies;
use App\Models\ProductQuote;
use App\Models\User;
class ProductQuotePolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model ?? null); }
    public function view(User $user, ProductQuote $model): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model ?? null); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model ?? null); }
    public function update(User $user, ProductQuote $model): bool { return $this->siteAllows($user, ['admin', 'editor', 'shop_manager'], $model ?? null); }
    public function delete(User $user, ProductQuote $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
    public function restore(User $user, ProductQuote $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
    public function forceDelete(User $user, ProductQuote $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
}
