<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers for web responses (v6 hardening).
 *
 * script-src keeps 'unsafe-inline'/'unsafe-eval' because Filament/Livewire
 * and the admin custom-scripts feature need them today; everything else
 * is locked down (object-src none, base-uri/form-action self, worker and
 * manifest self-only for the PWA). Sensitive paths additionally get
 * Cache-Control: no-store so admin/account/checkout/invoice HTML is not
 * kept by shared caches or the browser back-forward cache on shared PCs.
 * Coordinator: also add this middleware to the Filament panel stack
 * (AdminPanelProvider) — the web group alone does not cover /admin.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(self)');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        if (!$response->headers->has('Content-Security-Policy')) {
            $response->headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'", "base-uri 'self'", "object-src 'none'", "form-action 'self'",
                "img-src 'self' data: https:", "media-src 'self' https:",
                "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net",
                "font-src 'self' data: https://cdn.jsdelivr.net",
                "script-src 'self' 'unsafe-inline' 'unsafe-eval'",
                "connect-src 'self' ws: wss:", "frame-src https://maps.google.com https://www.google.com",
                "worker-src 'self'", "manifest-src 'self'",
                "frame-ancestors 'self'",
            ]));
        }
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        if ($this->isSensitive($request)) {
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('Pragma', 'no-cache');
        }
        return $response;
    }

    private function isSensitive(Request $request): bool
    {
        $path = trim($request->path(), '/');
        foreach ((array) config('arman.security.no_store_prefixes', []) as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) return true;
        }
        return false;
    }
}
