<?php
namespace App\Http\Middleware;
use App\Support\I18n;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
/**
 * fa/en locale from ?lang= (persisted to session) or the session value.
 * Default fa. No URL prefix, so existing routes/slugs never break.
 * Coordinator: append to the web middleware group (after StartSession,
 * i.e. in the default web stack) in bootstrap/app.php.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $requested = $request->query('lang');
        if (is_string($requested) && I18n::isSupported($requested)) {
            $locale = I18n::normalize($requested);
            if ($request->hasSession()) $request->session()->put('locale', $locale);
        } elseif ($request->hasSession() && I18n::isSupported($request->session()->get('locale'))) {
            $locale = I18n::normalize($request->session()->get('locale'));
        } else {
            $locale = I18n::DEFAULT_LOCALE;
        }
        app()->setLocale($locale);
        return $next($request);
    }
}
