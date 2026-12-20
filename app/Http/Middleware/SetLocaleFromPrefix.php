<?php
namespace App\Http\Middleware;
use App\Support\I18n;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Locale from URL prefix (v5): /en and /en/... => English, everything else
 * => Persian (default, no prefix). The URL is the source of truth, so this
 * must run AFTER the existing SetLocale (?lang=/session) middleware and
 * override it — otherwise returning from /en/... to / would stay English
 * from the session. Integration (coordinator, bootstrap/app.php):
 *   $middleware->web(append: [..., SetLocale::class, SetLocaleFromPrefix::class, ...]);
 * The /en mirror routes in routes/v5-builder.php also carry this middleware
 * explicitly, so they work even before that registration; only the
 * fa-after-en session stickiness needs the web-group registration.
 * Admin/API/install paths are never locale-prefixed and are left untouched.
 */
class SetLocaleFromPrefix
{
    private const EXCLUDED_PREFIXES = ['admin', 'api', 'install', 'livewire', 'filament'];

    public function handle(Request $request, Closure $next): Response
    {
        $first = $request->segment(1);
        if (!in_array($first, self::EXCLUDED_PREFIXES, true)) {
            $locale = $first === 'en' ? 'en' : I18n::DEFAULT_LOCALE;
            app()->setLocale($locale);
            if ($request->hasSession()) $request->session()->put('locale', $locale);
        }
        return $next($request);
    }
}
