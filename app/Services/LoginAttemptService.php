<?php
namespace App\Services;
use App\Models\LoginAttempt;
use Illuminate\Support\Facades\Schema;
use Throwable;
/**
 * Login-attempt recording + temporary lockout per email+IP.
 * Coordinator wiring (login controllers are outside this change):
 *   if (LoginAttemptService::isLocked($email, $request->ip())) { reject }
 *   ... attempt login ...
 *   LoginAttemptService::record($email, $request->ip(), $ok, $user?->id, $request->userAgent());
 * A successful login clears the failure history for that email+IP.
 */
class LoginAttemptService
{
    public const MAX_FAILURES = 5;
    public const WINDOW_MINUTES = 15;
    public const LOCK_MINUTES = 15;

    public static function record(string $email, ?string $ip, bool $successful, ?int $userId = null, ?string $userAgent = null): ?LoginAttempt
    {
        if (!Schema::hasTable('login_attempts')) return null;
        $email = self::normalize($email);
        try {
            $attempt = LoginAttempt::create([
                'email' => $email, 'ip_address' => $ip, 'user_id' => $userId,
                'successful' => $successful,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
                'locked_until' => (!$successful && self::recentFailures($email, $ip) + 1 >= self::MAX_FAILURES)
                    ? now()->addMinutes(self::LOCK_MINUTES) : null,
            ]);
            if ($successful) self::clear($email, $ip);
            return $attempt;
        } catch (Throwable) {
            return null;
        }
    }

    public static function isLocked(string $email, ?string $ip): bool
    {
        return self::lockedUntil($email, $ip) !== null;
    }

    /** When the lock lifts, or null when not locked. */
    public static function lockedUntil(string $email, ?string $ip): ?\Illuminate\Support\Carbon
    {
        if (!Schema::hasTable('login_attempts')) return null;
        $email = self::normalize($email);
        try {
            $explicit = LoginAttempt::where('email', $email)
                ->when($ip, fn ($q) => $q->where('ip_address', $ip))
                ->where('locked_until', '>', now())->max('locked_until');
            if ($explicit) return \Illuminate\Support\Carbon::parse($explicit);
            if (self::recentFailures($email, $ip) >= self::MAX_FAILURES) {
                $last = LoginAttempt::where('email', $email)
                    ->when($ip, fn ($q) => $q->where('ip_address', $ip))
                    ->where('successful', false)->latest()->first();
                return $last ? $last->created_at->addMinutes(self::LOCK_MINUTES) : null;
            }
        } catch (Throwable) {
        }
        return null;
    }

    public static function recentFailures(string $email, ?string $ip): int
    {
        if (!Schema::hasTable('login_attempts')) return 0;
        return LoginAttempt::where('email', self::normalize($email))
            ->when($ip, fn ($q) => $q->where('ip_address', $ip))
            ->where('successful', false)
            ->where('created_at', '>=', now()->subMinutes(self::WINDOW_MINUTES))
            ->count();
    }

    public static function remainingAttempts(string $email, ?string $ip): int
    {
        return max(0, self::MAX_FAILURES - self::recentFailures($email, $ip));
    }

    public static function clear(string $email, ?string $ip): void
    {
        if (!Schema::hasTable('login_attempts')) return;
        LoginAttempt::where('email', self::normalize($email))
            ->when($ip, fn ($q) => $q->where('ip_address', $ip))
            ->where('successful', false)->delete();
    }

    private static function normalize(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
