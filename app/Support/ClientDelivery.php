<?php
namespace App\Support;

use App\Models\Menu;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Client delivery (v9): a readiness checklist scored from real site
 * data, and a portable delivery-package export (settings + theme +
 * menus + page structure). The export explicitly strips every secret:
 * encrypted keys, API keys, merchant ids, passwords and raw script/CSS
 * settings never leave in the package.
 */
class ClientDelivery
{
    /** Keys that must never appear in an export, whatever the source. */
    public const NEVER_EXPORT = [
        'zibal_merchant', 'commerce_offline_account_info', 'ai_api_key_encrypted',
        'custom_css', 'head_scripts', 'footer_scripts', 'analytics_id', 'gtm_id',
        'arman_local_preview_site_id',
    ];

    /** The site the builder is working on (session project wins). */
    public static function currentSite(): ?\App\Models\Site
    {
        try {
            $id = null;
            try { $id = session('arman_current_site_id'); } catch (Throwable) {}
            return ($id ? \App\Models\Site::find($id) : null)
                ?? CurrentSite::get() ?? \App\Models\Site::primary();
        } catch (Throwable) {
            return null;
        }
    }

    private static function setting(string $key): mixed
    {
        try {
            if (!Schema::hasTable('settings')) return null;
            // fix-33: settings saved by the customizer for a non-primary
            // site live under "site:{id}:{key}". Read that row directly —
            // Setting::get() only sees it when the multisite module and
            // CurrentSite happen to be resolved, which left ticks yellow
            // after the item was already fixed.
            $site = self::currentSite();
            if ($site && !$site->is_primary) {
                $row = Setting::where('key', "site:{$site->id}:{$key}")->first();
                if ($row) return $row->value;
            }
            return Setting::get($key);
        } catch (Throwable) {
            return null;
        }
    }

    /** Restrict a query to the current site (unassigned rows included). */
    private static function scopeSite($query)
    {
        $site = self::currentSite();
        if (!$site || !Schema::hasColumn($query->getModel()->getTable(), 'site_id')) return $query;
        return $query->where(fn ($q) => $q->where('site_id', $site->id)->orWhereNull('site_id'));
    }

    /**
     * fix-110: demo content of the site being delivered (the builder
     * session project), not of whichever site the domain resolved to.
     * The BelongsToSite global scope follows CurrentSite (domain), so
     * on 127.0.0.1 it listed the primary site's demo product; deleting
     * it passed the checklist, then the session site's own copy showed
     * up again ("حذف کردم دوباره اومد"). Bypass that scope and pin
     * the query to currentSite() explicitly; unassigned rows count as
     * the primary site's, matching BelongsToSite's convention.
     */
    private static function demoQuery($query)
    {
        $query->withoutGlobalScope('site')
            ->where(fn ($q) => $q->where('slug', 'like', '%demo%')
                ->orWhere('title', 'like', '%نمونه%'));
        $site = self::currentSite();
        if ($site && Schema::hasColumn($query->getModel()->getTable(), 'site_id')) {
            $query->where(fn ($q) => $site->is_primary
                ? $q->where('site_id', $site->id)->orWhereNull('site_id')
                : $q->where('site_id', $site->id));
        }
        return $query;
    }

    /**
     * @return array{score:int, items:array<int,array{label:string,status:string,hint:string,url:?string}>}
     * status: pass | warn | fail
     */
    public static function checklist(): array
    {
        $customizer = url('/admin/customizer?section=general');
        $brand = url('/admin/customizer?section=brand');
        $settings = url('/admin/settings');
        $items = [];
        $add = function (string $label, string $status, string $hint, ?string $url = null, ?string $action = null) use (&$items): void {
            $items[] = compact('label', 'status', 'hint', 'url', 'action');
        };
        $filled = fn (string $key): bool => filled(self::setting($key));

        $add('نام سایت', $filled('site_name') ? 'pass' : 'fail',
            $filled('site_name') ? (string) self::setting('site_name') : 'نام سایت مشتری را وارد کنید.', $customizer);
        $headerCode = (string) self::setting('header_custom_code');
        $logoInHeaderCode = $headerCode !== '' && preg_match('/<img\b[^>]*\bsrc\s*=/i', $headerCode) === 1;
        $hasLogo = $filled('site_logo') || $logoInHeaderCode;
        $add('لوگو و فاوآیکون', $hasLogo ? 'pass' : 'warn',
            $hasLogo
                ? ($logoInHeaderCode && !$filled('site_logo')
                    ? 'لوگو در کد سفارشی هدر استفاده شده و فاوآیکون هم از همان ساخته می‌شود.'
                    : 'لوگو ست شده و فاوآیکون خودکار از همان لوگو ساخته می‌شود.')
                : 'یک لوگو آپلود کنید؛ فاوآیکون خودکار از همان ساخته می‌شود.', $brand);
        $add('تلفن تماس', $filled('phone') ? 'pass' : 'fail', 'در هدر/فوتر و صفحه تماس دیده می‌شود.', $settings);
        $add('ایمیل تماس', $filled('email') ? 'pass' : 'warn', 'ایمیل رسمی مشتری.', $settings);
        $add('آدرس', $filled('address') ? 'pass' : 'warn', 'آدرس دفتر/فروشگاه مشتری.', $settings);
        $add('نقشه (مختصات)', ($filled('map_lat') && $filled('map_lng')) ? 'pass' : 'warn',
            'عرض و طول جغرافیایی برای نقشه صفحه تماس.', $settings);
        $add('عنوان سئو', $filled('meta_title') ? 'pass' : 'fail', 'عنوانی که در گوگل دیده می‌شود.', $settings);
        $add('توضیحات متا', $filled('meta_description') ? 'pass' : 'warn', 'توضیح کوتاه زیر عنوان در گوگل.', $settings);

        $theme = Theme::active();
        $add('قالب فعال', 'pass', '«'.(Theme::meta($theme)['name'] ?? $theme).'» روی سایت فعال است.', url('/admin/theme-studio'));

        $pages = 0; $home = false; $menuItems = 0; $demo = 0; $demoItems = [];
        try {
            if (Schema::hasTable('pages')) {
                $pages = self::scopeSite(Page::where('is_published', true))->count();
                $home = self::scopeSite(Page::where('is_published', true)->where('is_home', true))->exists();
                foreach (self::demoQuery(Page::query())->get() as $demoPage) {
                    $demoItems[] = ['label' => 'برگه: '.$demoPage->title, 'type' => 'page', 'id' => $demoPage->id];
                }
            }
            if (Schema::hasTable('menus')) {
                $menuItems = self::scopeSite(Menu::where('location', 'header'))->withCount('items')->get()->sum('items_count');
            }
            if (Schema::hasTable('products')) {
                foreach (self::demoQuery(\App\Models\Product::query())->get() as $demoProduct) {
                    $demoItems[] = ['label' => 'محصول: '.$demoProduct->title, 'type' => 'product', 'id' => $demoProduct->id];
                }
            }
        } catch (Throwable) {
        }
        $demo = count($demoItems);
        $add('برگه‌های منتشرشده', $pages >= 3 ? 'pass' : ($pages > 0 ? 'warn' : 'fail'),
            $pages.' برگه منتشرشده'.($home ? ' (صفحه اصلی مشخص است)' : ' — صفحه اصلی مشخص نشده'), url('/admin/pages'));
        $add('منوی اصلی', $menuItems >= 3 ? 'pass' : ($menuItems > 0 ? 'warn' : 'fail'),
            $menuItems.' آیتم در منوی هدر', url('/admin/menus'));
        $add('فرم تماس', Route::has('contact.create') ? 'pass' : 'fail',
            'صفحه تماس و فرم پیام فعال است.', url('/contact'));
        $add('سایت‌مپ و robots', (Route::has('sitemap') && Route::has('robots')) ? 'pass' : 'fail',
            '/sitemap.xml و /robots.txt در دسترس‌اند (بدون فراخوانی شبکه بررسی شد).', url('/sitemap.xml'));
        $add('واکنش‌گرایی موبایل', file_exists(public_path('build/manifest.json')) ? 'pass' : 'warn',
            file_exists(public_path('build/manifest.json'))
                ? 'قالب واکنش‌گراست و فایل‌های CSS/JS ساخته شده‌اند.'
                : 'فایل‌های نهایی CSS/JS ساخته نشده‌اند؛ npm run build را اجرا کنید.', url('/admin/system-status'));

        $siteDomain = strtolower(trim((string) (self::currentSite()?->domain ?? '')));
        $siteDomain = preg_replace('#^https?://#', '', $siteDomain);
        $siteDomain = trim(explode('/', (string) $siteDomain)[0]);
        $domainIsLocal = $siteDomain === '' || str_contains($siteDomain, '127.0.0.1') || str_contains($siteDomain, 'localhost');
        $add('دامنه و HTTPS', $domainIsLocal ? 'warn' : 'pass',
            $domainIsLocal ? 'دامنه مشتری هنوز ست نشده است؛ دامنه کامل سایت را وارد کنید.'
                : 'دامنه مشتری ست شده است: '.$siteDomain.' (خروجی با https://'.$siteDomain.' ساخته می‌شود).', null, 'setDomain');

        $maintenance = filter_var(self::setting('maintenance_enabled'), FILTER_VALIDATE_BOOLEAN);
        $add('حالت تعمیرات خاموش', $maintenance ? 'fail' : 'pass',
            $maintenance ? 'سایت هنوز «به‌زودی» نشان می‌دهد؛ قبل از تحویل خاموشش کنید.' : 'سایت برای بازدیدکننده باز است.', $settings);


        $backups = [];
        try {
            $backups = \App\Support\Operations\BackupManager::list();
        } catch (Throwable) {
        }
        if ($backups === []) {
            // Windows paths / custom backup names: scan the known backup
            // directories directly for any zip file.
            foreach (array_unique([(string) config('arman.backup_path', ''), storage_path('app/backups')]) as $dir) {
                if ($dir === '' || !is_dir($dir)) continue;
                foreach (scandir($dir) ?: [] as $file) {
                    if (str_ends_with(strtolower($file), '.zip') && is_file($dir.DIRECTORY_SEPARATOR.$file)) {
                        $backups[] = ['name' => $file];
                    }
                }
            }
        }
        if ($backups === []) {
            try {
                if (Schema::hasTable('activity_logs')
                    && \App\Models\ActivityLog::where('action', 'backup.created')->exists()) {
                    $backups[] = ['name' => 'backup.created'];
                }
            } catch (Throwable) {
            }
        }
        $add('بکاپ قبل از تحویل', $backups !== [] ? 'pass' : 'warn',
            $backups !== [] ? count($backups).' بکاپ موجود است.' : 'قبل از تحویل یک بکاپ بگیرید.',
            url('/admin/system-status'));

        $add('محتوای نمونه/دمو', $demo === 0 ? 'pass' : 'warn',
            $demo === 0 ? 'محتوای نمونه‌ای پیدا نشد.'
                : $demo.' مورد نمونه/دمو پیدا شد؛ با دکمه «حذف» کنار هر مورد همان‌جا حذفش کنید.',
            null);
        if ($demoItems !== []) $items[array_key_last($items)]['links'] = $demoItems;

        // v18: customer editability. Custom code that hardcodes a phone,
        // email or product cards will NOT follow customer-panel edits;
        // warn until the builder uses {{placeholders}} / [[blocks]].
        $hardcoded = self::hardcodedContentWarnings();
        $add('محتوای قابل ویرایش مشتری', $hardcoded === [] ? 'pass' : 'warn',
            $hardcoded === []
                ? 'داخل کد سفارشی مقدار ثابت مشتری (تلفن/ایمیل/کارت محصول) پیدا نشد؛ تغییرات پنل مشتری روی سایت اعمال می‌شود.'
                : 'این‌ها داخل کد سفارشی ثابت شده‌اند و با تغییر پنل مشتری عوض نمی‌شوند: '
                    .implode('، ', $hardcoded)
                    .'. به‌جایشان از {{site.phone}}، {{site.email}}، {{hero.title}} و [[products]] استفاده کنید.',
            url('/admin/custom-codes'));

        $site = self::currentSite();
        $permsSet = ClientPermissions::isConfigured($site);
        $add('دسترسی‌های پنل مشتری', $permsSet ? 'pass' : 'warn',
            $permsSet
                ? 'دسترسی‌های مشتری این سایت تعیین شده و داخل زیپ تحویل می‌رود.'
                : 'هنوز دسترسی خاصی برای مشتری این سایت تعیین نشده؛ دسترسی پیش‌فرض (مدیریت محتوا و فروشگاه، بدون حذف) اعمال می‌شود.',
            url('/admin/customer-access'));

        $add('تست پنل مشتری قبل از تحویل', 'warn',
            'با حساب مشتری وارد /customer شوید: یک محصول و شماره تماس و عنوان صفحه اصلی را عوض کنید، '
            .'روی سایت ببینید تغییر کرده، و مطمئن شوید بخش‌های بدون دسترسی در منو نیستند و لینک مستقیمشان هم بسته است.',
            url('/customer'));

        $points = 0.0;
        foreach ($items as $item) {
            $points += $item['status'] === 'pass' ? 1 : ($item['status'] === 'warn' ? 0.5 : 0);
        }
        $score = $items === [] ? 0 : (int) round($points / count($items) * 100);
        return ['score' => $score, 'items' => $items];
    }

    /**
     * v18: customer-editable values hardcoded inside custom code.
     * Returns Persian descriptions of what was found; empty = the code
     * follows the customer panel (placeholders/blocks or no such values).
     */
    public static function hardcodedContentWarnings(): array
    {
        $warnings = [];
        $codes = '';
        foreach (['header_custom_code', 'footer_custom_code', 'home_custom_code'] as $key) {
            $codes .= "\n".(string) self::setting($key);
        }
        if (trim($codes) === '') return [];
        // Iranian mobile / landline written literally, without {{site.phone}}.
        if (preg_match('/(?<!\d)(?:\+?98|0)9\d{9}(?!\d)/', $codes)
            && !str_contains($codes, '{{site.phone}}')) {
            $warnings[] = 'شماره تماس ثابت داخل کد';
        }
        if (preg_match('/[\w.+-]+@[\w-]+\.[\w.]+/', $codes)
            && !str_contains($codes, '{{site.email}}')) {
            $warnings[] = 'ایمیل ثابت داخل کد';
        }
        // Hand-written product-card links instead of [[products]].
        if (preg_match_all('#href=["\']/products/[^"\']+["\']#', $codes) >= 2
            && !str_contains($codes, '[[products')) {
            $warnings[] = 'کارت‌های محصول دستی داخل کد';
        }
        return $warnings;
    }

    /** True when a settings key is secret and must be stripped. */
    public static function isSecretExportKey(string $key): bool
    {
        $base = str_starts_with($key, 'site:') ? substr($key, strrpos($key, ':') + 1) : $key;
        return Setting::isSecretKey($key)
            || in_array($base, self::NEVER_EXPORT, true)
            || preg_match('/(password|secret|token|api[_-]?key|merchant|private)/i', $base) === 1;
    }

    /**
     * Delivery package: settings (secrets stripped), active theme
     * (custom theme definition included), menus and page structure.
     * Structure only — no user accounts, orders or passwords.
     */
    public static function exportPackage(): array
    {
        $settings = [];
        try {
            if (Schema::hasTable('settings')) {
                foreach (Setting::all() as $row) {
                    if (self::isSecretExportKey((string) $row->key)) continue;
                    if (str_starts_with((string) $row->key, 'site:')) continue;
                    $settings[$row->key] = $row->value;
                }
            }
        } catch (Throwable) {
        }

        $active = Theme::active();
        $custom = Theme::custom($active);
        $menus = [];
        $pages = [];
        try {
            if (Schema::hasTable('menus')) {
                foreach (Menu::with('items')->get() as $menu) {
                    $menus[] = [
                        'name' => $menu->name, 'location' => $menu->location,
                        'items' => $menu->items->map(fn ($i) => [
                            'title' => $i->title, 'url' => $i->url, 'sort_order' => $i->sort_order,
                        ])->all(),
                    ];
                }
            }
            if (Schema::hasTable('pages')) {
                $pages = Page::orderBy('sort_order')->get()
                    ->map(fn (Page $p) => [
                        'title' => $p->title, 'slug' => $p->slug, 'template' => $p->template,
                        'is_home' => (bool) $p->is_home, 'is_published' => (bool) $p->is_published,
                        'excerpt' => $p->excerpt, 'blocks' => $p->blocks,
                    ])->all();
            }
        } catch (Throwable) {
        }

        return [
            'arman_client_delivery' => 1,
            'core_version' => config('arman.version', '9.0.0'),
            'exported_at' => now()->toIso8601String(),
            'site_name' => $settings['site_name'] ?? null,
            'active_theme' => $active,
            'custom_theme' => $custom ? ThemeStudio::exportArray($custom)['theme'] : null,
            'settings' => $settings,
            'menus' => $menus,
            'pages' => $pages,
            'checklist_score' => self::checklist()['score'],
            'note' => 'بدون رمز، کلید API و اطلاعات پرداخت. برای بازگردانی روی سایت دیگر: قالب سفارشی را از استودیو قالب وارد کنید و تنظیمات را از شخصی‌ساز.',
        ];
    }
}
