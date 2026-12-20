<?php
namespace App\Policies;
use App\Models\PushSubscription;
use App\Models\User;
/**
 * Arman v8 policy: personal data — the owner or a super admin only.
 * Site staff roles do not grant access to another person's rows.
 */
class PushSubscriptionPolicy
{
    public function viewAny(User $user): bool { return $user->isSuperAdmin(); }
    public function view(User $user, PushSubscription $model): bool
    {
        return $user->isSuperAdmin() || (int) $model->user_id === (int) $user->id;
    }
    public function create(User $user): bool { return true; }
    public function update(User $user, PushSubscription $model): bool { return $this->view($user, $model); }
    public function delete(User $user, PushSubscription $model): bool { return $this->view($user, $model); }
    public function restore(User $user, PushSubscription $model): bool { return $user->isSuperAdmin(); }
    public function forceDelete(User $user, PushSubscription $model): bool { return $user->isSuperAdmin(); }
}
