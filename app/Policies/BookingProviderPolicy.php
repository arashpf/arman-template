<?php
namespace App\Policies;
use App\Models\BookingProvider;
use App\Models\User;
/**
 * v6: this resource had NO policy, so Filament allowed every panel user
 * (including authors) to view/edit/delete its records.
 */
class BookingProviderPolicy
{
    use \App\Policies\Concerns\SiteAwarePolicy;
    public function viewAny(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], null); }
    public function view(User $user, BookingProvider $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model); }
    public function create(User $user): bool { return $this->siteAllows($user, ['admin', 'editor'], null); }
    public function update(User $user, BookingProvider $model): bool { return $this->siteAllows($user, ['admin', 'editor'], $model); }
    public function delete(User $user, BookingProvider $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function restore(User $user, BookingProvider $model): bool { return $this->siteAllows($user, ['admin'], $model); }
    public function forceDelete(User $user, BookingProvider $model): bool { return $this->siteAllows($user, ['admin'], $model); }
}
