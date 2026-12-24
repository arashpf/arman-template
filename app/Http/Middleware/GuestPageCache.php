<?php
namespace App\Http\Middleware;
use App\Support\CurrentSite;
use App\Support\I18n;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
/**
 * Full-page cache for guests only. Conservative by design:
 *  - GET/HEAD, unauthenticated, 200 text/html responses only
 *  - never admin/account/cart/checkout/install/payment/forms/api paths
 *  - query strings are refused except lang/page (no token/preview/search)
 *  - skipped when the session holds flash data or a cart, so a guest with
 *    items never sees another guest's header state
 * Coordinator: append to web group AFTER SetLocale/ResolveSite. Call
 * GuestPageCache::invalidate() after content/settings changes (or schedule
 * it); the version counter makes invalidation O(1) on any cache store.
 */
class GuestPageCache
{
    public const TTL_SECONDS = 300;
    private const VERSION_KEY = 'arman.guest_page_cache.version';
    private const ALLOWED_QUERY = ['lang', 'page'];
    private const EXCLUDED_PREFIXES = [
        'admin', 'account', 'cart', 'checkout', 'install', 'payment',
        'forms', 'api', 'newsletter', 'contact', 'booking', 'search', 'up',
        // v6 audit: tokenised/sensitive GET pages must never be shared
        // between guests (invoice token, course access token, downloads,
        // builder preview, booking cancel token, gift-card check...).
        'invoice', 'download', 'orders', 'builder', 'two-factor', 'learn',
        'reserve', 'campaign', 'gift-card', 'compare', 'locale',
        'manifest.webmanifest', 'sw.js', 'offline',
    ];

    public static function invalidate(): void
    {
        try {
            Cache::forever(self::VERSION_KEY, (int) Cache::get(self::VERSION_KEY, 1) + 1);
        } catch (Throwable) {
        }
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->cacheable($request)) return $next($request);
        $key = $this->key($request);
        try {
            $cached = Cache::get($key);
        } catch (Throwable) {
            $cached = null;
        }
        if (is_array($cached) && isset($cached['content'])) {
            return response($cached['content'], $cached['status'] ?? 200, [
                'Content-Type' => $cached['content_type'] ?? 'text/html; charset=UTF-8',
                'X-Arman-Cache' => 'HIT',
            ]);
        }

        $response = $next($request);
        $cacheControl = strtolower((string) $response->headers->get('Cache-Control'));
        $content = (string) $response->getContent();
        // v6: never cache a page carrying a CSRF token (it belongs to one
        // session; serving it to another guest breaks forms and leaks the
        // token), a Set-Cookie header, or a private/no-store directive.
        // Laravel/Symfony stamp every fresh response with the default
        // "no-cache, private"; that default must not disable the cache.
        // An explicit private/no-store directive still refuses sharing.
        $explicitPrivate = str_contains($cacheControl, 'private')
            && $cacheControl !== 'no-cache, private';
        $shareable = !str_contains($cacheControl, 'no-store')
            && !$explicitPrivate
            && !$response->headers->has('Set-Cookie')
            && !str_contains($content, 'name="_token"')
            && !str_contains($content, 'csrf-token');
        if ($response->getStatusCode() === 200 && $shareable
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            try {
                Cache::put($key, [
                    'status' => 200,
                    'content' => $response->getContent(),
                    'content_type' => $response->headers->get('Content-Type'),
                ], self::TTL_SECONDS);
            } catch (Throwable) {
            }
            $response->headers->set('X-Arman-Cache', 'MISS');
        }
        return $response;
    }

    private function cacheable(Request $request): bool
    {
        if (!in_array($request->method(), ['GET', 'HEAD'], true)) return false;
        if ($request->user() !== null) return false;
        if ($request->ajax() || $request->expectsJson()) return false;
        $path = trim($request->path(), '/');
        foreach (self::EXCLUDED_PREFIXES as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) return false;
        }
        foreach (array_keys($request->query()) as $param) {
            if (!in_array($param, self::ALLOWED_QUERY, true)) return false;
        }
        if ($request->hasSession()) {
            $session = $request->session();
            if ($session->has('success') || $session->has('error') || $session->has('errors')) return false;
            // Cart lives at session cart.{site}.items (App\Support\Cart).
            $cart = $session->get('cart');
            if (is_array($cart)) {
                foreach ($cart as $siteCart) {
                    if (!empty($siteCart['items'])) return false;
                }
            }
        }
        return true;
    }

    private function key(Request $request): string
    {
        $query = array_intersect_key($request->query(), array_flip(self::ALLOWED_QUERY));
        ksort($query);
        $version = 1;
        try { $version = (int) Cache::get(self::VERSION_KEY, 1); } catch (Throwable) {}
        return 'arman.guest_page.'.sha1(implode('|', [
            $version, CurrentSite::id() ?? 'main', I18n::current(),
            $request->path(), http_build_query($query),
        ]));
    }
}
