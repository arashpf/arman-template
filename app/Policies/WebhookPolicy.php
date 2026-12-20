<?php
namespace App\Policies;
use App\Models\Webhook;
use App\Models\User;
class WebhookPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function view(User $user, Webhook $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function update(User $user, Webhook $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function delete(User $user, Webhook $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function restore(User $user, Webhook $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
    public function forceDelete(User $user, Webhook $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null, strictAdmin: true); }
}
