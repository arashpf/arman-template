<?php
namespace App\Services\Security;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Login-session management on Laravel's existing `sessions` table
 * (id, user_id, ip_address, user_agent, payload, last_activity).
 * Only meaningful with the database session driver; with other drivers
 * list() returns [] and logoutOthers() falls back to regenerating the
 * current session + rotating the remember token. Coordinator: set
 * SESSION_DRIVER=database for full device management.
 */
class SessionManager
{
    public function usesDatabaseDriver(): bool
    {
        return config('session.driver') === 'database' && Schema::hasTable('sessions');
    }

    /**
     * Active sessions of a user, newest first. The current session (when the
     * request is given) is flagged; session ids are never returned in full.
     * @return array<int,array{id:string,ip:?string,user_agent:?string,last_activity:int,is_current:bool}>
     */
    public function list(User $user, ?Request $request = null): array
    {
        if (!$this->usesDatabaseDriver()) return [];
        $currentId = $request?->hasSession() ? $request->session()->getId() : null;
        return DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn ($row) => [
                'id' => $row->id,
                'ip' => $row->ip_address,
                'user_agent' => $row->user_agent,
                'last_activity' => (int) $row->last_activity,
                'is_current' => $currentId !== null && hash_equals($row->id, $currentId),
            ])->all();
    }

    /** Revoke one session of the user (not the current one). */
    public function revoke(User $user, string $sessionId, ?Request $request = null): bool
    {
        if (!$this->usesDatabaseDriver()) return false;
        $currentId = $request?->hasSession() ? $request->session()->getId() : null;
        if ($currentId !== null && hash_equals($sessionId, $currentId)) return false;
        $deleted = DB::table('sessions')->where('user_id', $user->id)->where('id', $sessionId)->delete();
        if ($deleted) ActivityLogger::log('security.session_revoked', $user, 'یک نشست ورود باطل شد');
        return $deleted > 0;
    }

    /**
     * Log out every other device: delete the user's other session rows,
     * rotate the remember-me token and regenerate the current session id.
     * Returns how many other sessions were removed.
     */
    public function logoutOthers(User $user, Request $request): int
    {
        $removed = 0;
        if ($this->usesDatabaseDriver() && $request->hasSession()) {
            $removed = DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }
        // Remember-me cookies on other devices stop working after rotation.
        $user->forceFill(['remember_token' => \Illuminate\Support\Str::random(60)])->save();
        if ($request->hasSession()) $request->session()->regenerate();
        ActivityLogger::log('security.logout_others', $user, "خروج از {$removed} دستگاه دیگر");
        return $removed;
    }
}
