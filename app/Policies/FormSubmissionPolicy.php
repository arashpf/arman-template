<?php
namespace App\Policies;
use App\Models\FormSubmission;
use App\Models\User;
class FormSubmissionPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function view(User $user, FormSubmission $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function update(User $user, FormSubmission $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function delete(User $user, FormSubmission $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function restore(User $user, FormSubmission $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model ?? null); }
    public function forceDelete(User $user, FormSubmission $model): bool { return $this->siteAllows($user, ['admin'], $model ?? null); }
}
