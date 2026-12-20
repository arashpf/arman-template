<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Support\I18n;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
/**
 * Language switcher: GET /locale/{fa|en} (route to be registered by the
 * coordinator as name "locale.switch"). Stores the choice in the session
 * and redirects back to the same page (same-host referer only).
 */
class LocaleController extends Controller
{
    public function switch(Request $request, string $locale): RedirectResponse
    {
        abort_unless(I18n::isSupported($locale), 404);
        $locale = I18n::normalize($locale);
        $request->session()->put('locale', $locale);
        app()->setLocale($locale);

        $referer = $request->headers->get('referer');
        if ($referer && parse_url($referer, PHP_URL_HOST) === $request->getHost()) {
            return redirect()->to(I18n::urlFor($referer, $locale));
        }
        return redirect()->route('home');
    }
}
