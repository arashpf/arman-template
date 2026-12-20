<?php
namespace App\Http\Middleware;

use App\Models\PageView;
use App\Models\Setting;
use App\Support\CurrentSite;
use App\Support\GrowthModules;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Privacy-first page-view tracking.
 *
 * - No raw IP is stored and no tracking cookie is set. The visitor is a
 *   daily-rotating HMAC hash (date + ip + user-agent, salted with APP_KEY),
 *   so the same person counts once per day and cannot be followed across days.
 * - Only the referrer *host* is kept, never the full URL or query string.
 * - Honours "Do Not Track" (DNT: 1) and Sec-GPC, skips bots, admin/API/asset
 *   paths, non-GET requests and non-HTML responses.
 * - Can be switched off from settings (module_analytics_enabled /
 *   analytics_enabled). Recording never breaks the response.
 *
 * Coordinator wiring: append to the web middleware group in bootstrap/app.php.
 */
class TrackPageView
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        try {
            $this->record($request, $response);
        } catch (Throwable) {
            // Analytics must never break a page.
        }
        return $response;
    }

    private function record(Request $request, Response $response): void
    {
        if (!$request->isMethod('GET') || $request->ajax() || $request->expectsJson()) return;
        if ($response->getStatusCode() !== 200) return;
        if (!str_contains((string) $response->headers->get('Content-Type'), 'text/html')) return;
        if ($request->header('DNT') === '1' || $request->header('Sec-GPC') === '1') return;
        if ($request->is('admin', 'admin/*', 'api/*', 'up', 'install*', 'livewire/*', 'filament/*')) return;
        if (preg_match('/\.(css|js|map|png|jpe?g|gif|svg|webp|ico|woff2?|ttf|xml|txt|json)$/i', $request->path())) return;
        if (!GrowthModules::enabled('analytics')) return;
        if (filter_var(Setting::get('analytics_enabled', '1'), FILTER_VALIDATE_BOOLEAN) === false) return;
        if (!Schema::hasTable('page_views')) return;

        $ua = (string) $request->userAgent();
        $device = self::device($ua);
        if ($device === 'bot') return;

        $path = '/'.ltrim($request->path(), '/');
        PageView::create([
            'site_id' => CurrentSite::id(),
            'path' => mb_substr($path === '//' ? '/' : $path, 0, 500),
            'visitor_hash' => self::visitorHash($request),
            'referrer_host' => self::referrerHost($request),
            'locale' => mb_substr((string) app()->getLocale(), 0, 10),
            'device' => $device,
            'viewed_at' => now(),
        ]);
    }

    /** Daily anonymous hash; the raw IP/UA are inputs only, never stored. */
    public static function visitorHash(Request $request): string
    {
        $salt = (string) config('app.key');
        return hash_hmac(
            'sha256',
            now()->toDateString().'|'.$request->ip().'|'.(string) $request->userAgent(),
            $salt
        );
    }

    private static function referrerHost(Request $request): ?string
    {
        $referrer = (string) $request->headers->get('referer', '');
        if ($referrer === '') return null;
        $host = parse_url($referrer, PHP_URL_HOST);
        if (!is_string($host) || $host === '') return null;
        // Same-site navigation is not a traffic source.
        if (strcasecmp($host, $request->getHost()) === 0) return null;
        return mb_substr(strtolower($host), 0, 190);
    }

    private static function device(string $ua): string
    {
        if ($ua === '') return 'unknown';
        if (preg_match('/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|headless/i', $ua)) return 'bot';
        if (preg_match('/ipad|tablet|playbook|silk/i', $ua)) return 'tablet';
        if (preg_match('/mobile|iphone|ipod|android.*mobile|windows phone/i', $ua)) return 'mobile';
        return 'desktop';
    }
}
