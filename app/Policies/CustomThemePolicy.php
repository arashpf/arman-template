<?php
namespace App\Policies;

use App\Models\CustomTheme;
use App\Models\User;

/**
 * Theme Studio (v9) is admin-only, like the customizer: a custom theme
 * carries custom CSS, so per-site editor roles must not reach it.
 */
class CustomThemePolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;

    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin'], null, strictAdmin: true); }
    public function view(User $user, CustomTheme $model): bool { return $this->siteAllows($user, ['admin'], $model, strictAdmin: true); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin'], null, strictAdmin: true); }
    public function update(User $user, CustomTheme $model): bool { return $this->siteAllows($user, ['admin'], $model, strictAdmin: true); }
    public function delete(User $user, CustomTheme $model): bool { return $this->siteAllows($user, ['admin'], $model, strictAdmin: true); }
    public function restore(User $user, CustomTheme $model): bool { return $this->siteAllows($user, ['admin'], $model, strictAdmin: true); }
    public function forceDelete(User $user, CustomTheme $model): bool { return $this->siteAllows($user, ['admin'], $model, strictAdmin: true); }
}
