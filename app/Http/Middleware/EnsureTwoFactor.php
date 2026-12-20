<?php
namespace App\Http\Middleware;
use App\Services\TotpService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;
/**
 * Challenges staff users who have CONFIRMED TOTP two-factor and have not
 * verified in this session yet. Guards against lockout:
 *  - users without confirmed 2FA are never challenged
 *  - if the challenge route is not registered, requests pass through
 *  - the challenge and logout routes themselves are always allowed
 * Coordinator: add to Filament panel authMiddleware (after Authenticate)
 * and optionally to the web group for account pages.
 */
class EnsureTwoFactor
{
    public const SESSION_KEY = 'arman.two_factor_verified';
    public const VERIFIED_TTL_MINUTES = 720; // 12h

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user || !TotpService::isEnabled($user)) return $next($request);
        if (!Route::has('two-factor.challenge')) return $next($request);
        if ($request->routeIs('two-factor.*') || $request->routeIs('filament.admin.auth.logout')
            || $request->is('admin/logout', 'account/logout')) {
            return $next($request);
        }
        $verified = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;
        if (is_array($verified)
            && ($verified['user_id'] ?? null) === $user->id
            && ($verified['at'] ?? 0) > now()->subMinutes(self::VERIFIED_TTL_MINUTES)->timestamp) {
            return $next($request);
        }
        if ($request->expectsJson()) {
            return response()->json(['message' => 'تأیید دومرحله‌ای لازم است.'], 403);
        }
        return redirect()->route('two-factor.challenge');
    }

    public static function markVerified(Request $request): void
    {
        if ($request->hasSession()) {
            $request->session()->put(self::SESSION_KEY, [
                'user_id' => $request->user()?->id, 'at' => now()->timestamp,
            ]);
        }
    }
}
