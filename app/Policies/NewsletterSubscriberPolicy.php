<?php
namespace App\Policies;
use App\Models\NewsletterSubscriber;
use App\Models\User;
class NewsletterSubscriberPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function view(User $user, NewsletterSubscriber $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function update(User $user, NewsletterSubscriber $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function delete(User $user, NewsletterSubscriber $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function restore(User $user, NewsletterSubscriber $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function forceDelete(User $user, NewsletterSubscriber $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
}
