<?php
namespace App\Services\Security;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * New-login detection + logging (v5), built on the existing ActivityLog.
 * Call recordLogin() right after a successful authentication (coordinator:
 * an Illuminate\Auth\Events\Login listener is the cleanest hook — see
 * v5-notes-a.md). A login counts as "new device" when no earlier
 * security.login entry exists for the same IP + user-agent pair; such
 * logins are additionally logged as security.login_new_device so the panel
 * (or a future mail/SMS notifier) can surface them. This class only logs;
 * sending notifications is deliberately left to the integrator.
 */
class LoginLogger
{
    /** @return bool true when this looks like a new device/location */
    public static function recordLogin(User $user, ?Request $request = null): bool
    {
        $request ??= request();
        $ip = $request?->ip();
        $agent = (string) $request?->userAgent();
        $isNew = false;
        try {
            if (Schema::hasTable('activity_logs')) {
                $seen = ActivityLog::where('user_id', $user->id)
                    ->where('action', 'security.login')
                    ->where('ip_address', $ip)
                    ->where('description', 'like', '%'.substr(hash('sha256', $agent), 0, 16).'%')
                    ->exists();
                $isNew = !$seen;
            }
        } catch (Throwable) {
            $isNew = false;
        }
        $fingerprint = substr(hash('sha256', $agent), 0, 16);
        ActivityLogger::log('security.login', $user, "ورود موفق [{$fingerprint}] ".mb_substr($agent, 0, 120));
        if ($isNew) {
            ActivityLogger::log('security.login_new_device', $user, "ورود از دستگاه/مکان جدید [{$fingerprint}] ".mb_substr($agent, 0, 120));
        }
        return $isNew;
    }
}
