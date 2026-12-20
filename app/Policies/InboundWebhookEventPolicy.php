<?php
namespace App\Policies;
use App\Models\InboundWebhookEvent;
use App\Models\User;
/** Arman v7 policy: site-aware (per-site roles + record ownership). */
class InboundWebhookEventPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin'], null, true); }
    public function view(User $user, InboundWebhookEvent $model): bool
    {
        return $this->siteAllows($user, ['admin'], $model, true);
    }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin'], null, true); }
    public function update(User $user, InboundWebhookEvent $model): bool { return $this->siteAllows($user, ['admin'], $model, true); }
    public function delete(User $user, InboundWebhookEvent $model): bool { return $this->siteAllows($user, ['admin'], $model, true); }
    public function restore(User $user, InboundWebhookEvent $model): bool { return $this->siteAllows($user, ['admin'], $model, true); }
    public function forceDelete(User $user, InboundWebhookEvent $model): bool { return $this->siteAllows($user, ['admin'], $model, true); }
}
