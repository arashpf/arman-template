<?php
namespace App\Policies;
use App\Models\AssignmentSubmission;
use App\Models\User;
/** Arman v7 policy: site-aware (per-site roles + record ownership). */
class AssignmentSubmissionPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], null); }
    public function view(User $user, AssignmentSubmission $model): bool
    {
        if ($model->user_id && (int) $model->user_id === (int) $user->id) return true;
        return $this->siteAllows($user, ['admin', 'editor'], $model);
    }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], null); }
    public function update(User $user, AssignmentSubmission $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model); }
    public function delete(User $user, AssignmentSubmission $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, AssignmentSubmission $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, AssignmentSubmission $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
