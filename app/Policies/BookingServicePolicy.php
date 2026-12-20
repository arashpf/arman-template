<?php
namespace App\Policies;
use App\Models\BookingService;
use App\Models\User;
/**
 * v6: this resource had NO policy, so Filament allowed every panel user
 * (including authors) to view/edit/delete its records.
 */
class BookingServicePolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], null); }
    public function view(User $user, BookingService $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], null); }
    public function update(User $user, BookingService $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model); }
    public function delete(User $user, BookingService $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, BookingService $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, BookingService $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
