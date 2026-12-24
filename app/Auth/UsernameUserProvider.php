<?php
namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Schema;

/**
 * Login by username OR email: the customer panel asks for the username the
 * builder set for that site; staff can still sign in with their email.
 */
class UsernameUserProvider extends EloquentUserProvider
{
    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        $login = $credentials['username'] ?? $credentials['email'] ?? null;
        if (!is_string($login) || $login === '') {
            return parent::retrieveByCredentials($credentials);
        }
        $query = $this->createModel()->newQuery();
        try {
            if (Schema::hasColumn('users', 'username')) {
                $query->where(fn ($q) => $q->where('username', $login)->orWhere('email', $login));
            } else {
                $query->where('email', $login);
            }
        } catch (\Throwable) {
            $query->where('email', $login);
        }
        return $query->first();
    }
}
