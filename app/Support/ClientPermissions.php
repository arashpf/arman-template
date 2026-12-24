<?php
namespace App\Support;

use App\Models\Setting;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * v18: per-site customer-panel permission matrix.
 *
 * The builder decides, per site, what the customer may do in /customer:
 * each module gets a level (none < view < create < edit < delete).
 * Stored as one JSON settings row per site ("site:{id}:client_permissions",
 * global "client_permissions" for the primary/customer install), so it
 * travels inside the customer zip with the other settings and is imported
 * on the customer server automatically. No migration needed.
 *
 * Enforcement is server-side: SiteAwarePolicy consults this class for
 * client-role users (menu hiding alone is never the protection), and the
 * customer pages check canAccess() the same way. Builder admins/staff are
 * never restricted by this matrix.
 */
class ClientPermissions
{
    public const SETTING_KEY = 'client_permissions';

    /** module => Persian label */
    public const MODULES = [
        'products' => 'محصولات',
        'categories' => 'دسته‌ها',
        'articles' => 'مقاله‌ها',
        'pages' => 'صفحه‌ها',
        'media' => 'رسانه (عکس و فایل)',
        'orders' => 'سفارش‌ها',
        'coupons' => 'کد تخفیف',
        'customers' => 'مشتریان',
        'reports' => 'گزارش‌ها',
        'settings' => 'تنظیمات تماس و فروشگاه',
        'reviews' => 'نظرات و نظرهای محصولات',
        'finance' => 'مالی (اشتراک، کیف پول، تراکنش‌ها)',
        'support' => 'درخواست‌های پشتیبانی',
        'activity' => 'آخرین فعالیت‌ها',
        'homepage' => 'محتوای صفحه اصلی و هدر/فوتر (اختیاری، پیش‌فرض بسته)',
    ];

    /** level => [rank, Persian label] */
    public const LEVELS = [
        'none' => [0, 'بدون دسترسی'],
        'view' => [1, 'فقط مشاهده'],
        'create' => [2, 'مشاهده و ساخت'],
        'edit' => [3, 'ساخت و ویرایش'],
        'delete' => [4, 'ساخت، ویرایش و حذف'],
    ];

    /** action => minimum level rank */
    private const ACTION_RANK = [
        'view' => 1, 'viewAny' => 1,
        'create' => 2,
        'edit' => 3, 'update' => 3,
        'delete' => 4, 'restore' => 4, 'forceDelete' => 4,
    ];

    /**
     * Default when the builder never set anything: exactly the fixed
     * access v14-v17 gave every customer (shop+content edit, no delete),
     * so existing sites keep working unchanged after upgrading.
     */
    public static function defaults(): array
    {
        return [
            'products' => 'edit', 'categories' => 'edit', 'articles' => 'edit',
            'pages' => 'edit', 'media' => 'edit', 'orders' => 'edit',
            'coupons' => 'edit', 'customers' => 'view', 'reports' => 'view',
            'settings' => 'edit', 'reviews' => 'edit', 'finance' => 'view',
            'support' => 'view', 'activity' => 'view',
            // v19: homepage/hero editing is NOT in the PDF model; builder-optional only.
            'homepage' => 'none',
        ];
    }

    /** preset key => [label, module levels] */
    public static function presets(): array
    {
        $none = array_fill_keys(array_keys(self::MODULES), 'none');
        return [
            'content' => ['فقط محتوا', array_merge($none, [
                'products' => 'edit', 'categories' => 'edit', 'articles' => 'edit',
                'pages' => 'view', 'media' => 'edit', 'settings' => 'edit',
                'reviews' => 'edit', 'support' => 'view',
            ])],
            'shop' => ['مدیریت فروشگاه', array_merge($none, [
                'products' => 'edit', 'categories' => 'edit', 'articles' => 'edit',
                'pages' => 'view', 'media' => 'edit', 'orders' => 'edit',
                'coupons' => 'edit', 'customers' => 'view', 'reports' => 'view',
                'settings' => 'edit', 'reviews' => 'edit', 'finance' => 'view',
                'support' => 'view', 'activity' => 'view',
            ])],
            'manager' => ['مدیر سایت', array_fill_keys(array_keys(self::MODULES), 'delete')],
        ];
    }

    /** Sanitize an arbitrary array into a valid matrix. */
    public static function sanitize(array $levels): array
    {
        $out = array_fill_keys(array_keys(self::MODULES), 'none'); // v19: missing = off
        foreach (self::MODULES as $module => $label) {
            $level = $levels[$module] ?? null;
            if (is_string($level) && isset(self::LEVELS[$level])) $out[$module] = $level;
        }
        return $out;
    }

    private static function storageKey(?Site $site): string
    {
        return $site && !$site->is_primary
            ? "site:{$site->id}:".self::SETTING_KEY
            : self::SETTING_KEY;
    }

    /** True when the builder explicitly saved a matrix for this site. */
    public static function isConfigured(?Site $site): bool
    {
        try {
            if (!Schema::hasTable('settings')) return false;
            return Setting::where('key', self::storageKey($site))->exists();
        } catch (Throwable) {
            return false;
        }
    }

    /** Effective matrix for a site (defaults when never configured). */
    public static function forSite(?Site $site): array
    {
        try {
            if (Schema::hasTable('settings')) {
                $raw = Setting::where('key', self::storageKey($site))->value('value');
                if (is_string($raw) && $raw !== '') {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded)) return self::sanitize($decoded);
                }
            }
        } catch (Throwable) {
        }
        return self::defaults();
    }

    /** Save the matrix for one site (builder admin only — callers check). */
    public static function setForSite(?Site $site, array $levels): array
    {
        $clean = self::sanitize($levels);
        Setting::set(self::storageKey($site),
            json_encode($clean, JSON_UNESCAPED_UNICODE), 'client');
        return $clean;
    }

    public static function levelFor(?Site $site, string $module): string
    {
        return self::forSite($site)[$module] ?? 'none';
    }

    /** May this matrix level perform $action on $module? */
    public static function allows(array $matrix, string $module, string $action): bool
    {
        $level = $matrix[$module] ?? 'none';
        $rank = self::LEVELS[$level][0] ?? 0;
        return $rank >= (self::ACTION_RANK[$action] ?? 99);
    }

    /**
     * The site a client user belongs to (their client membership), used
     * when no model/current site is known yet.
     */
    public static function clientSiteOf(?User $user): ?Site
    {
        if (!$user) return null;
        try {
            if (Schema::hasTable('site_user')) {
                return $user->sites()->wherePivot('role', 'client')->first();
            }
        } catch (Throwable) {
        }
        return null;
    }

    /**
     * Server-side check for a client-role user. Returns null when the
     * matrix does not apply (builder admin/staff, or not a client of the
     * site) so existing policy logic decides; true/false when it does.
     */
    public static function clientAllows(User $user, string $module, string $action, ?int $siteId = null): ?bool
    {
        if (!isset(self::MODULES[$module])) return null;
        if ($user->isSuperAdmin() || $user->hasRole('admin', 'editor', 'shop_manager', 'author')) {
            return null; // builder side: matrix never restricts staff
        }
        $site = $siteId ? Site::find($siteId) : null;
        $site ??= CurrentSite::get() ?? self::clientSiteOf($user);
        if (!$site) return null;
        try {
            if ($user->siteRole($site) !== 'client') return null;
        } catch (Throwable) {
            return null;
        }
        return self::allows(self::forSite($site), $module, $action);
    }

    /**
     * Customer-panel page gate: logged-in client of a site + matrix check.
     * Used by canAccess() of the /customer pages (direct URL => 403).
     */
    public static function currentClientCan(string $module, string $action = 'view'): bool
    {
        $user = Auth::guard('customer')->user();
        if (!$user instanceof User) return false;
        if ($user->isAdmin() || $user->hasRole('admin', 'editor', 'shop_manager', 'author')) return false;
        $site = self::clientSiteOf($user) ?? CurrentSite::get();
        if (!$site || $user->siteRole($site) !== 'client') return false;
        return self::allows(self::forSite($site), $module, $action);
    }
}
