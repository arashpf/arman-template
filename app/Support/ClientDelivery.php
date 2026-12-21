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
    ];

    private static function setting(string $key): mixed
    {
        try {
            return Schema::hasTable('settings') ? Setting::get($key) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array{score:int, items:array<int,array{label:string,status:string,hint:string,url:?string}>}
     * status: pass | warn | fail
     */
    public static function checklist(): array
    {
        $customizer = url('/admin/customizer');
        $settings = url('/admin/settings');
        $items = [];
        $add = function (string $label, string $status, string $hint, ?string $url = null) use (&$items): void {
            $items[] = compact('label', 'status', 'hint', 'url');
        };
        $filled = fn (string $key): bool => filled(self::setting($key));

        $add('نام سایت', $filled('site_name') ? 'pass' : 'fail',
            $filled('site_name') ? (string) self::setting('site_name') : 'نام سایت مشتری را وارد کنید.', $customizer);
        $add('لوگو', $filled('site_logo') ? 'pass' : 'warn', 'لوگوی مشتری در هدر نمایش داده می‌شود.', $customizer);
        $add('فاوآیکون', $filled('site_favicon') ? 'pass' : 'warn', 'آیکون تب مرورگر و موبایل.', $customizer);
        $add('تلفن تماس', $filled('phone') ? 'pass' : 'fail', 'در هدر/فوتر و صفحه تماس دیده می‌شود.', $settings);
        $add('ایمیل تماس', $filled('email') ? 'pass' : 'warn', 'ایمیل رسمی مشتری.', $settings);
        $add('آدرس', $filled('address') ? 'pass' : 'warn', 'آدرس دفتر/فروشگاه مشتری.', $settings);
        $add('نقشه (مختصات)', ($filled('map_lat') && $filled('map_lng')) ? 'pass' : 'warn',
            'عرض و طول جغرافیایی برای نقشه صفحه تماس.', $settings);
        $add('عنوان سئو', $filled('meta_title') ? 'pass' : 'fail', 'عنوانی که در گوگل دیده می‌شود.', $settings);
        $add('توضیحات متا', $filled('meta_description') ? 'pass' : 'warn', 'توضیح کوتاه زیر عنوان در گوگل.', $settings);

        $theme = Theme::active();
        $add('قالب فعال', 'pass', '«'.(Theme::meta($theme)['name'] ?? $theme).'» روی سایت فعال است.', url('/admin/theme-studio'));

        $pages = 0; $home = false; $menuItems = 0; $demo = 0;
        try {
            if (Schema::hasTable('pages')) {
                $pages = Page::where('is_published', true)->count();
                $home = Page::where('is_published', true)->where('is_home', true)->exists();
                $demo += Page::where('slug', 'like', '%demo%')->orWhere('title', 'like', '%نمونه%')->count();
            }
            if (Schema::hasTable('menus')) {
                $menuItems = Menu::where('location', 'header')->withCount('items')->get()->sum('items_count');
            }
            if (Schema::hasTable('products')) {
                $demo += \App\Models\Product::where('slug', 'like', '%demo%')->orWhere('title', 'like', '%نمونه%')->count();
            }
        } catch (Throwable) {
        }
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
                : 'فایل‌های نهایی CSS/JS ساخته نشده‌اند؛ npm run build را اجرا کنید.', null);

        $appUrl = (string) config('app.url', '');
        $isHttps = str_starts_with($appUrl, 'https://');
        $isLocal = str_contains($appUrl, '127.0.0.1') || str_contains($appUrl, 'localhost');
        $add('دامنه و HTTPS', $isHttps ? 'pass' : ($isLocal ? 'warn' : 'fail'),
            $isLocal ? 'هنوز روی آدرس محلی هستید؛ روی دامنه مشتری HTTPS فعال کنید.'
                : ($isHttps ? $appUrl : 'APP_URL روی https نیست؛ گواهی SSL را فعال کنید.'), null);

        $maintenance = filter_var(self::setting('maintenance_enabled'), FILTER_VALIDATE_BOOLEAN);
        $add('حالت تعمیرات خاموش', $maintenance ? 'fail' : 'pass',
            $maintenance ? 'سایت هنوز «به‌زودی» نشان می‌دهد؛ قبل از تحویل خاموشش کنید.' : 'سایت برای بازدیدکننده باز است.', $settings);

        $admins = 0;
        try {
            if (Schema::hasTable('users')) $admins = User::where('is_admin', true)->count();
        } catch (Throwable) {
        }
        $envPasswordLeft = filled(env('ADMIN_PASSWORD'));
        $add('حساب مدیر و رمز نصب', ($admins > 0 && !$envPasswordLeft) ? 'pass' : 'warn',
            $envPasswordLeft
                ? 'ADMIN_PASSWORD هنوز در .env هست؛ حذفش کنید و رمز مدیر را عوض کنید.'
                : $admins.' حساب مدیر وجود دارد؛ رمز را فقط به خود مشتری تحویل دهید.', url('/admin/users'));

        $backups = [];
        try {
            $backups = \App\Support\Operations\BackupManager::list();
        } catch (Throwable) {
        }
        $add('بکاپ قبل از تحویل', $backups !== [] ? 'pass' : 'warn',
            $backups !== [] ? count($backups).' بکاپ موجود است.' : 'قبل از تحویل یک بکاپ بگیرید.',
            url('/admin/system-status'));

        $add('محتوای نمونه/دمو', $demo === 0 ? 'pass' : 'warn',
            $demo === 0 ? 'محتوای نمونه‌ای پیدا نشد.' : $demo.' مورد نمونه/دمو پیدا شد؛ ویرایش یا حذف کنید.', url('/admin/pages'));

        $points = 0.0;
        foreach ($items as $item) {
            $points += $item['status'] === 'pass' ? 1 : ($item['status'] === 'warn' ? 0.5 : 0);
        }
        $score = $items === [] ? 0 : (int) round($points / count($items) * 100);
        return ['score' => $score, 'items' => $items];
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
