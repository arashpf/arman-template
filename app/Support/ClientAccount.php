<?php
namespace App\Support;

use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * v15: the limited customer-panel account of ONE site. The builder sets its
 * username/password in the admin panel; every site has its own separate
 * login. The password is only ever stored hashed (User cast) and only the
 * hash travels inside that site's customer zip — never plain text, never
 * the builder admin account, never other sites.
 */
class ClientAccount
{
    /** Current client-panel user of this site (site_user role=client). */
    public static function forSite(Site $site): ?User
    {
        if (!Schema::hasTable('site_user') || !Schema::hasTable('users')) return null;
        return $site->users()->wherePivot('role', 'client')
            ->where('users.is_admin', false)->orderBy('users.id')->first();
    }

    /**
     * Create/update this site's client account. Empty password keeps the
     * current one (required when creating). Returns the user.
     */
    public static function setCredentials(Site $site, string $name, string $username, ?string $password): User
    {
        $username = strtolower(trim($username));
        if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,59}$/', $username)) {
            throw new InvalidArgumentException('نام کاربری باید ۳ تا ۶۰ حرف انگلیسی/عدد باشد (نقطه، خط تیره و زیرخط مجاز است).');
        }
        if (!Schema::hasColumn('users', 'username')) {
            throw new InvalidArgumentException('اول مایگریشن را اجرا کنید: php artisan migrate');
        }
        $user = self::forSite($site);
        $taken = User::where('username', $username)
            ->when($user, fn ($q) => $q->whereKeyNot($user->id))->exists();
        if ($taken) {
            throw new InvalidArgumentException('این نام کاربری قبلاً برای سایت/کاربر دیگری استفاده شده است؛ یک نام دیگر انتخاب کنید.');
        }
        if (!$user && (blank($password) || strlen((string) $password) < 8)) {
            throw new InvalidArgumentException('برای ساخت حساب پنل مشتری، رمز حداقل ۸ حرفی تعیین کنید.');
        }
        if (filled($password) && strlen((string) $password) < 8) {
            throw new InvalidArgumentException('رمز پنل مشتری باید حداقل ۸ حرف باشد.');
        }

        $domain = $site->domain ?: 'arman.local';
        $user ??= new User();
        $user->forceFill([
            'name' => trim($name) !== '' ? trim($name) : ($site->name ?: 'مدیر سایت'),
            'username' => $username,
            // Internal unique email only; login is by username.
            'email' => $user->exists && $user->email ? $user->email : $username.'@'.$domain,
            'role' => 'customer',
            'is_admin' => false,
            'site_id' => $site->id,
        ]);
        if (filled($password)) {
            $user->password = $password; // hashed by the model cast
        }
        $user->save();

        if (Schema::hasTable('site_user')) {
            DB::table('site_user')->updateOrInsert(
                ['site_id' => $site->id, 'user_id' => $user->id],
                ['role' => 'client', 'updated_at' => now(), 'created_at' => now()]
            );
        }
        return $user;
    }

    /** Export payload for the customer zip: hash only, no plain password. */
    public static function exportForSite(Site $site): ?array
    {
        $user = self::forSite($site);
        if (!$user || blank($user->username)) return null;
        return [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'password_hash' => $user->password,
            'role' => 'customer',
        ];
    }

    /** Recreate the client account on the customer server from the zip data. */
    public static function import(array $data, ?Site $site): ?User
    {
        $username = strtolower(trim((string) ($data['username'] ?? '')));
        $hash = (string) ($data['password_hash'] ?? '');
        if ($username === '' || $hash === '' || !Schema::hasTable('users')
            || !Schema::hasColumn('users', 'username')) {
            return null;
        }
        $user = User::where('username', $username)->first() ?? new User();
        $user->forceFill([
            'name' => (string) ($data['name'] ?? 'مدیر سایت'),
            'username' => $username,
            'email' => (string) ($data['email'] ?? $username.'@arman.local'),
            'role' => 'customer',
            'is_admin' => false,
            'site_id' => $site?->id,
        ]);
        // Already a hash: write it directly so the cast does not re-hash it.
        $user->setAttribute('password', $hash);
        $user->save();
        if ($site && Schema::hasTable('site_user')) {
            DB::table('site_user')->updateOrInsert(
                ['site_id' => $site->id, 'user_id' => $user->id],
                ['role' => 'client', 'updated_at' => now(), 'created_at' => now()]
            );
        }
        return $user;
    }
}
