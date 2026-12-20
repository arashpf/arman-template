<?php
namespace App\Policies;
use App\Models\Article;
use App\Models\User;
class ArticlePolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor', 'author'], $model ?? null); }
    public function view(User $user, Article $model): bool { return $this->siteAllows($user, ['admin', 'editor', 'author'], $model ?? null); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor', 'author'], $model ?? null); }
    public function update(User $user, Article $model): bool { return $this->siteAllows($user, ['admin', 'editor', 'author'], $model ?? null); }
    public function delete(User $user, Article $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function restore(User $user, Article $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function forceDelete(User $user, Article $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
}
