<?php
namespace App\Http\Middleware;
use App\Models\Site;
use App\Support\CurrentSite;
use App\Support\LocalPreviewSite;
use App\Support\Modules;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
class ResolveSite
{
    private ?int $setPreviewCookie = null;

    public function handle(Request $request, Closure $next): Response
    {
        try {
            if (Modules::enabled('multisite') && Schema::hasTable('sites')) {
                $site = Site::forDomain($request->getHost());
                // v6: with ARMAN_UNKNOWN_DOMAIN=404 an unregistered Host
                // header no longer silently serves the primary site
                // (host-header cache poisoning / wrong-site content).
                if (config('arman.multisite.unknown_domain') === '404'
                    && $site && $site->domain
                    && strcasecmp((string) $site->domain, $request->getHost()) !== 0
                    && !$this->isLocalPreviewHost($request->getHost())) {
                    abort(404);
                }
                $sessionSiteApplied = false;
                // v10: in the panel, the project opened from the project
                // home (session) wins over the host name.
                if ($request->hasSession() && ($request->is('admin', 'admin/*', 'customer', 'customer/*', 'livewire/*') || $this->isLocalPreviewHost($request->getHost()))) {
                    $openedId = $request->session()->get('arman_current_site_id');
                    if ($openedId && ($opened = Site::find($openedId))) {
                        $site = $opened;
                        $sessionSiteApplied = true;
                        // Remember the project the builder opened so a phone
                        // on the same LAN (no admin session) previews it too.
                        // Only builder-panel page loads update the memory, so
                        // a customer-panel session can never overwrite it.
                        if ($request->is('admin', 'admin/*')) {
                            LocalPreviewSite::remember($opened);
                        }
                    }
                }
                // Mobile LAN preview (fix40): private-network host only —
                // a real customer domain never reaches this branch, so no
                // APP_ENV gate (that silently broke fix38/39 when APP_ENV
                // was not "local"). Order: signed preview link from the
                // panel, then the cookie that link sets, then the
                // server-side memory of the project the builder has open.
                if (!$sessionSiteApplied
                    && $this->isLocalPreviewHost($request->getHost())
                    && !$request->is('admin', 'admin/*', 'customer', 'customer/*')) {
                    $linkId = (int) $request->query('arman_preview_site', 0);
                    if (LocalPreviewSite::validToken($linkId, $request->query('arman_preview_key'))
                        && ($preview = Site::find($linkId))) {
                        $site = $preview;
                        $this->setPreviewCookie = $preview->id;
                        LocalPreviewSite::remember($preview);
                    } elseif (($cookieId = (int) $request->cookie(LocalPreviewSite::COOKIE, 0))
                        && ($preview = Site::find($cookieId))) {
                        $site = $preview;
                    } else {
                        $previewId = LocalPreviewSite::id();
                        if ($previewId && ($preview = Site::find($previewId))) $site = $preview;
                    }
                }
                CurrentSite::set($site);
            } else {
                CurrentSite::set(null);
            }
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e; // the strict unknown-domain 404 above
        } catch (Throwable) {
            // Before installation there is no sites table yet.
        }
        $response = $next($request);
        if ($this->setPreviewCookie) {
            $response->headers->setCookie(cookie(LocalPreviewSite::COOKIE, (string) $this->setPreviewCookie, 60 * 24 * 30));
        }
        return $response;
    }

    private function isLocalPreviewHost(string $host): bool
    {
        $host = strtolower(trim($host, "[] \t"));
        if (in_array($host, ['localhost', '::1'], true)) return true;
        // fix39: fix38 used a filter flag constant that does not exist
        // in PHP; it threw an Error that the catch above swallowed, so
        // every LAN-IP request silently fell back to the primary site.
        // Check the private IPv4 ranges manually instead.
        $long = ip2long($host);
        if ($long === false) return false;
        $long = $long & 0xFFFFFFFF;
        foreach ([['10.0.0.0', 8], ['172.16.0.0', 12], ['192.168.0.0', 16], ['127.0.0.0', 8]] as [$network, $bits]) {
            $mask = $bits === 0 ? 0 : (0xFFFFFFFF << (32 - $bits)) & 0xFFFFFFFF;
            if (($long & $mask) === ((ip2long($network) & 0xFFFFFFFF) & $mask)) return true;
        }
        return false;
    }
}
