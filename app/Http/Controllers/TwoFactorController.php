<?php
namespace App\Http\Controllers;
use App\Http\Middleware\EnsureTwoFactor;
use App\Services\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
/**
 * TOTP challenge after login. Coordinator routes (auth + throttle:10,1):
 *   GET  /two-factor          name: two-factor.challenge
 *   POST /two-factor          name: two-factor.verify
 * Accepts a 6-digit authenticator code or a single-use recovery code.
 */
class TwoFactorController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (!$user || !TotpService::isEnabled($user)) {
            return redirect()->to('/admin');
        }
        return view('auth.two-factor');
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user, 403);
        $request->validate(['code' => ['required', 'string', 'max:32']]);

        $key = 'two-factor:'.$user->id.':'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['code' => 'تلاش‌های ناموفق زیاد است؛ چند دقیقه صبر کنید.']);
        }

        $code = trim((string) $request->input('code'));
        $ok = TotpService::verifyForUser($user, $code)
            || TotpService::verifyRecoveryCode($user, $code);
        if (!$ok) {
            RateLimiter::hit($key, 300);
            return back()->withErrors(['code' => 'کد واردشده درست نیست.']);
        }

        RateLimiter::clear($key);
        EnsureTwoFactor::markVerified($request);
        $request->session()->regenerate();
        EnsureTwoFactor::markVerified($request); // regenerate keeps data, re-assert anyway
        return redirect()->intended('/admin');
    }
}
