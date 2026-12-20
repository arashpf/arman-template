<?php
namespace App\Http\Middleware;
use App\Support\CurrentSite;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Site-scoped authorisation for admin export/report endpoints (v6).
 *
 * v5 exports (leads CSV, analytics CSV) only checked a global staff role,
 * so an editor of site A could export site B by passing ?site_id= or by
 * hitting the export on site B's domain. Attach this middleware to those
 * routes (coordinator, routes/web.php + routes/v5-growth.php):
 *
 *   ->middleware(['auth', EnsureSiteAccess::class.':admin,editor,shop_manager'])
 *
 * Rules: super admin passes; otherwise the user needs one of the given
 * global roles AND (when a site is resolved or ?site_id= is present)
 * membership of that site — unless the user has no site memberships at
 * all (legacy single-site install), in which case the global role is
 * enough for the current/primary site only. Per-site roles map onto the
 * global names (owner/admin => admin, editor => editor, ...).
 */
class EnsureSiteAccess
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        abort_unless($user, 403);
        if ($user->isSuperAdmin()) return $next($request);
        $roles = $roles ?: ['admin', 'editor', 'shop_manager'];

        $siteId = $request->filled('site_id') ? $request->integer('site_id') : CurrentSite::id();
        $siteRole = $siteId ? $user->siteRole($siteId) : null;
        $effective = match ($siteRole) {
            'owner', 'admin' => ['admin', 'editor', 'shop_manager', 'author'],
            'editor' => ['editor', 'author'],
            'shop_manager' => ['shop_manager'],
            'author' => ['author'],
            default => [],
        };
        if (array_intersect($roles, $effective)) return $next($request);

        if (!$user->hasRole(...$roles)) abort(403);
        // Legacy single-site staff (no site_user rows) keep working on the
        // current site, but may not pull another site's data by id.
        $hasMemberships = false;
        try {
            $hasMemberships = \Illuminate\Support\Facades\Schema::hasTable('site_user')
                && $user->sites()->exists();
        } catch (\Throwable) {
        }
        if ($hasMemberships) abort(403);
        if ($request->filled('site_id') && CurrentSite::id()
            && $request->integer('site_id') !== CurrentSite::id()) {
            abort(403);
        }
        return $next($request);
    }
}
