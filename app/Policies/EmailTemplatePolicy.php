<?php
namespace App\Policies;
use App\Models\EmailTemplate;
use App\Models\User;
class EmailTemplatePolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function view(User $user, EmailTemplate $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function update(User $user, EmailTemplate $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
    public function delete(User $user, EmailTemplate $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
    public function restore(User $user, EmailTemplate $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
    public function forceDelete(User $user, EmailTemplate $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
}
