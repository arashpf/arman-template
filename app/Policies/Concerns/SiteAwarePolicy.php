<?php
namespace App\Policies\Concerns;

use App\Models\Site;
use App\Models\User;
use App\Support\CurrentSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Multisite-aware authorisation shared by all policies (v6).
 *
 * v5 policies only checked the global role, so (a) a global editor could
 * open another client's records when the panel was reached on that
 * client's domain, and (b) a per-site editor (global role "customer",
 * site_user role "editor") was denied everything — the v5 per-site roles
 * were decorative. This trait fixes both:
 *
 *  - super admin (is_admin) always passes;
 *  - a per-site role grants the equivalent global capabilities on THAT
 *    site only (owner/admin => admin+editor+shop_manager+author,
 *    editor => editor+author, shop_manager => shop_manager,
 *    author => author);
 *  - a global role passes for a site-scoped record only when the user is
 *    a member of that site, or has no site memberships at all (legacy
 *    single-site install) and the record belongs to the current/primary
 *    site. Records with a null site_id belong to the primary site.
 *  - $strictAdmin policies (users, sites, api tokens, webhooks, activity
 *    log, redirects...) never grant via per-site roles: a site owner must
 *    not be able to promote themselves to super admin or read other
 *    sites' webhook secrets.
 */
trait SiteAwarePolicy
{
    /**
     * @param string[] $roles global roles that may perform the action
     */
    /** v18: policy class => customer-permission module. */
    private const CLIENT_MODULES = [
        'ProductPolicy' => 'products',
        'CategoryPolicy' => 'categories',
        'ArticlePolicy' => 'articles',
        'PagePolicy' => 'pages',
        'MediaPolicy' => 'media',
        'OrderPolicy' => 'orders',
        'CouponPolicy' => 'coupons',
        'AbandonedCartPolicy' => 'orders',
        'CommentPolicy' => 'reviews',
        'ContactMessagePolicy' => 'support',
        'WalletTransactionPolicy' => 'finance',
        'UserSubscriptionPolicy' => 'finance',
    ];

    protected function siteAllows(User $user, array $roles, ?Model $model = null, bool $strictAdmin = false): bool
    {
        if ($user->isSuperAdmin()) return true;

        $siteId = $this->policySiteId($model);

        // v18: per-site customer permission matrix. For a client-role
        // user on a mapped module the matrix is authoritative (it can
        // both restrict below the old fixed access and grant delete);
        // for everyone else it returns null and the rules below decide.
        // This is the server-side gate behind menu visibility, so a
        // direct URL or action is denied exactly like the hidden menu.
        if (!$strictAdmin) {
            $module = self::CLIENT_MODULES[class_basename(static::class)] ?? null;
            if ($module !== null) {
                $action = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2)[1]['function'] ?? 'view';
                $client = \App\Support\ClientPermissions::clientAllows($user, $module, $action, $siteId);
                if ($client !== null) {
                    // v19: wallet/subscription records are view-only for the
                    // customer even at higher matrix levels (no balance edits).
                    if (in_array(class_basename(static::class), ['WalletTransactionPolicy', 'UserSubscriptionPolicy'], true)
                        && !in_array($action, ['view', 'viewAny'], true)) return false;
                    return $client;
                }
            }
        }

        if (!$strictAdmin && $siteId !== null) {
            $effective = match ($user->siteRole($siteId)) {
                'owner', 'admin' => ['admin', 'editor', 'shop_manager', 'author'],
                'editor' => ['editor', 'author'],
                'shop_manager' => ['shop_manager'],
                'author' => ['author'],
                // v14 limited client: shop + content of own site only.
                'client' => ['shop_manager', 'editor', 'author'],
                default => [],
            };
            if (array_intersect($roles, $effective)) return true;
        }

        if (!$user->hasRole(...$roles)) return false;
        if ($strictAdmin) return $user->hasRole('admin');

        // Global role, site-scoped record: membership or legacy rules.
        if ($siteId === null) return true;
        if ($user->siteRole($siteId) !== null) return true;
        if ($this->userHasMemberships($user)) return false;
        // Legacy staff without memberships: current/primary site only.
        $currentId = CurrentSite::id();
        if ($currentId !== null) return $siteId === $currentId;
        try {
            $primaryId = Schema::hasTable('sites') ? Site::primary()?->id : null;
        } catch (Throwable) {
            $primaryId = null;
        }
        return $primaryId === null || $siteId === $primaryId;
    }

    /** Site a record belongs to (null = not site-scoped / primary). */
    protected function policySiteId(?Model $model): ?int
    {
        if ($model instanceof Site) return $model->id;
        if ($model !== null && isset($model->site_id) && $model->site_id) {
            return (int) $model->site_id;
        }
        // viewAny/create and unassigned rows: the site being administered.
        return CurrentSite::id();
    }

    private function userHasMemberships(User $user): bool
    {
        try {
            return Schema::hasTable('site_user') && $user->sites()->exists();
        } catch (Throwable) {
            return false;
        }
    }
}
