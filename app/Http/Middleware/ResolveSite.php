<?php
namespace App\Http\Middleware;
use App\Models\Site;
use App\Support\CurrentSite;
use App\Support\Modules;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
class ResolveSite
{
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
                    && !in_array($request->getHost(), ['localhost', '127.0.0.1', '::1'], true)) {
                    abort(404);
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
        return $next($request);
    }
}
