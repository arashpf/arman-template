<?php
namespace App\Services\Security;
use Illuminate\Validation\Rules\Password;

/**
 * Admin/staff password policy (v5): minimum length + mixed case + numbers,
 * symbols required for admins. Use rules() in form requests / Filament
 * fields and validate() for a plain error list. Existing passwords are not
 * retroactively invalidated; apply on create/change/reset.
 */
class PasswordPolicy
{
    public const MIN_LENGTH = 10;
    public const ADMIN_MIN_LENGTH = 12;

    /** Laravel validation rules for a password field. */
    public static function rules(bool $admin = false): array
    {
        $rule = Password::min($admin ? self::ADMIN_MIN_LENGTH : self::MIN_LENGTH)
            ->mixedCase()->numbers();
        if ($admin) $rule->symbols();
        return ['required', 'string', $rule];
    }

    /** @return string[] Persian error messages; empty = acceptable */
    public static function validate(string $password, bool $admin = false): array
    {
        $errors = [];
        $min = $admin ? self::ADMIN_MIN_LENGTH : self::MIN_LENGTH;
        if (mb_strlen($password) < $min) $errors[] = "رمز عبور باید دست‌کم {$min} نویسه باشد.";
        if (!preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password)) {
            $errors[] = 'رمز عبور باید حرف کوچک و بزرگ انگلیسی داشته باشد.';
        }
        if (!preg_match('/\d/', $password)) $errors[] = 'رمز عبور باید عدد داشته باشد.';
        if ($admin && !preg_match('/[^A-Za-z0-9]/', $password)) {
            $errors[] = 'رمز عبور مدیر باید نویسه ویژه (مثل ! یا #) داشته باشد.';
        }
        if (preg_match('/^(.)\1+$/u', $password)) $errors[] = 'رمز عبور نباید از تکرار یک نویسه ساخته شود.';
        return $errors;
    }

    public static function isStrong(string $password, bool $admin = false): bool
    {
        return self::validate($password, $admin) === [];
    }
}
