<?php
namespace App\Support;

use App\Models\Setting;
use App\Models\Site;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\QueryException;
use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

/**
 * Standalone customer delivery: one site -> one zip that runs on the
 * customer's server (backend + frontend + limited /customer panel + only
 * that site's data/media + install guide). The builder admin panel
 * (AdminPanelProvider, builder pages/resources/widgets/views) is NOT in
 * the zip and /admin redirects to /customer there. Other sites, the
 * builder database, .env and secrets never enter the zip.
 * Before export the full customer domain is applied: site domain, absolute
 * localhost/old-domain links and APP_URL of the package are rewritten;
 * media links stay relative (/storage/...) so they work on any domain.
 */
class SiteExporter
{
    /** Content tables exported for the single site (site_id filtered). */
    public const TABLES = [
        'categories', 'media_folders', 'media', 'pages', 'products',
        'product_variants', 'articles', 'menus', 'menu_items', 'coupons',
        'shipping_methods', 'reusable_blocks', 'custom_themes', 'faqs',
        'team_members', 'portfolio_items', 'services', 'certificates',
        'seo_keywords', 'seo_backlinks', 'seo_checklist_items',
    ];

    private const SECRET_PATTERN = '/(password|secret|token|api[_-]?key|merchant|private[_-]?key)/i';

    public static function normalizeDomain(string $domain): string
    {
        $domain = strtolower(trim($domain));
        $domain = preg_replace('#^https?://#', '', $domain);
        $domain = explode('/', $domain)[0];
        $domain = preg_replace('/:\d+$/', '', $domain);
        if (!preg_match('/^(?=.{4,253}$)([a-z0-9-]+\.)+[a-z]{2,}$/', $domain)) {
            throw new InvalidArgumentException('دامنه معتبر نیست؛ مثل mihansangshekan.com وارد کنید.');
        }
        return $domain;
    }

    /** Rewrite localhost/old-domain absolute links; media becomes relative. */
    public static function rewriteLinks(string $text, string $domain, ?string $oldDomain = null): string
    {
        // Media first: any host + /storage/... -> relative /storage/...
        $text = preg_replace('#https?://[^/\s"\'<>]+(/storage/)#i', '$1', $text) ?? $text;
        $hosts = ['127\.0\.0\.1(?::\d+)?', 'localhost(?::\d+)?'];
        if ($oldDomain && $oldDomain !== $domain) {
            $hosts[] = preg_quote($oldDomain, '#');
            $hosts[] = 'www\.'.preg_quote($oldDomain, '#');
        }
        return preg_replace('#https?://(?:'.implode('|', $hosts).')#i', 'https://'.$domain, $text) ?? $text;
    }

    /**
     * Set the full customer domain on the site before export: site record,
     * its settings (incl. custom code) and content links/slugs.
     * @return array{domain:string, settings:int, rows:int, warning:?string}
     */
    /** Normalize a site name for duplicate detection (fa/ar letters, ZWNJ). */
    private static function normalizeSiteName(?string $name): string
    {
        $name = mb_strtolower(trim((string) $name));
        $name = strtr($name, ['ي' => 'ی', 'ك' => 'ک', 'ة' => 'ه']);
        return preg_replace('/[^\p{L}\p{N}]+/u', '', $name) ?? '';
    }

    public static function applyDomain(Site $site, string $domain): array
    {
        $domain = self::normalizeDomain($domain);
        $old = $site->domain ? strtolower((string) $site->domain) : null;
        $warning = null;
        // Duplicate guard: another site record may already hold this domain
        // (e.g. the same client site created twice). Never surface raw SQL.
        $holder = Site::query()->whereKeyNot($site->id)
            ->whereIn(DB::raw('LOWER(domain)'), [$domain, 'www.'.$domain])->first();
        if ($holder) {
            $sameSite = self::normalizeSiteName($holder->name) !== ''
                && self::normalizeSiteName($holder->name) === self::normalizeSiteName($site->name);
            if (!$sameSite) {
                throw new InvalidArgumentException(
                    'دامنه '.$domain.' قبلاً روی سایت «'.$holder->name.'» ثبت شده است. '
                    .'اول دامنه آن سایت را تغییر دهید یا اگر تکراری است حذفش کنید، بعد دوباره تلاش کنید.');
            }
            if ($holder->is_primary) {
                $warning = 'این دامنه روی رکورد تکراری «'.$holder->name.'» (سایت اصلی) ثبت است؛ '
                    .'لینک‌ها به‌روز شدند ولی دامنه جابه‌جا نشد. رکورد تکراری را بررسی کنید.';
            } else {
                // Same logical site created twice: move the domain to the
                // record the admin is working on, clear it from the duplicate.
                $holder->forceFill(['domain' => null])->save();
                $warning = 'سایت «'.$holder->name.'» دوبار ساخته شده بود؛ دامنه از رکورد تکراری '
                    .'به همین سایت منتقل شد. رکورد تکراری را از «سایت‌ها» حذف کنید.';
            }
        }
        if (!$warning || !$holder?->is_primary) {
            try {
                $site->forceFill(['domain' => $domain])->save();
            } catch (QueryException $e) {
                if (!str_contains($e->getMessage(), 'sites_domain_unique')
                    && !str_contains($e->getMessage(), 'Duplicate entry')) throw $e;
                throw new InvalidArgumentException(
                    'دامنه '.$domain.' قبلاً روی سایت دیگری ثبت شده است. '
                    .'اگر آن سایت تکراری است حذفش کنید یا دامنه‌اش را تغییر دهید، بعد دوباره تلاش کنید.');
            }
        }

        $settings = 0;
        if (Schema::hasTable('settings')) {
            $prefix = $site->is_primary ? null : "site:{$site->id}:";
            foreach (DB::table('settings')->get() as $row) {
                $key = (string) $row->key;
                $mine = $prefix === null
                    ? !str_starts_with($key, 'site:')
                    : str_starts_with($key, $prefix);
                if (!$mine || !is_string($row->value)) continue;
                $new = self::rewriteLinks($row->value, $domain, $old);
                if ($new !== $row->value) {
                    DB::table('settings')->where('id', $row->id)->update(['value' => $new]);
                    cache()->forget("setting.{$key}");
                    $settings++;
                }
            }
        }

        $rows = 0;
        foreach (['pages', 'products', 'articles'] as $table) {
            if (!Schema::hasTable($table)) continue;
            $cols = array_values(array_intersect(
                ['body', 'description', 'excerpt', 'blocks', 'custom_code'],
                Schema::getColumnListing($table)
            ));
            if ($cols === []) continue;
            $query = DB::table($table);
            if (Schema::hasColumn($table, 'site_id')) {
                $query->where(fn ($w) => $site->is_primary
                    ? $w->where('site_id', $site->id)->orWhereNull('site_id')
                    : $w->where('site_id', $site->id));
            }
            foreach ($query->get() as $row) {
                $update = [];
                foreach ($cols as $col) {
                    if (is_string($row->{$col} ?? null)) {
                        $new = self::rewriteLinks($row->{$col}, $domain, $old);
                        if ($new !== $row->{$col}) $update[$col] = $new;
                    }
                }
                if ($update) { DB::table($table)->where('id', $row->id)->update($update); $rows++; }
            }
        }
        if (Schema::hasTable('menu_items')) {
            foreach (DB::table('menu_items')->get() as $item) {
                if (!is_string($item->url ?? null)) continue;
                $new = self::rewriteLinks($item->url, $domain, $old);
                if ($new !== $item->url) {
                    DB::table('menu_items')->where('id', $item->id)->update(['url' => $new]);
                    $rows++;
                }
            }
        }
        return ['domain' => $domain, 'settings' => $settings, 'rows' => $rows, 'warning' => $warning];
    }

    /** Only this site's data; secrets stripped, custom design code kept. */
    public static function siteData(Site $site, string $domain): array
    {
        $domain = self::normalizeDomain($domain);
        $settings = [];
        if (Schema::hasTable('settings')) {
            $rows = DB::table('settings')->get();
            // Global first, this site's overrides win; other sites excluded.
            foreach ([false, true] as $overridePass) {
                foreach ($rows as $row) {
                    $key = (string) $row->key;
                    $isOverride = str_starts_with($key, "site:{$site->id}:");
                    if ($overridePass !== $isOverride) continue;
                    if (!$isOverride && str_starts_with($key, 'site:')) continue;
                    $base = $isOverride ? substr($key, strlen("site:{$site->id}:")) : $key;
                    if (in_array($base, Setting::ENCRYPTED_KEYS, true)) continue;
                    if (preg_match(self::SECRET_PATTERN, $base)) continue;
                    if ($base === 'ai_api_key_encrypted') continue;
                    $value = is_string($row->value)
                        ? self::rewriteLinks($row->value, $domain, $site->domain)
                        : $row->value;
                    $settings[$base] = ['value' => $value, 'group' => $row->group ?? 'general'];
                }
            }
        }

        $tables = [];
        $menuIds = $productIds = [];
        foreach (self::TABLES as $table) {
            if (!Schema::hasTable($table)) continue;
            $query = DB::table($table);
            if ($table === 'menu_items' && $menuIds) {
                $query->whereIn('menu_id', $menuIds);
            } elseif ($table === 'product_variants' && $productIds) {
                $query->whereIn('product_id', $productIds);
            } elseif (Schema::hasColumn($table, 'site_id')) {
                $query->where(fn ($w) => $site->is_primary
                    ? $w->where('site_id', $site->id)->orWhereNull('site_id')
                    : $w->where('site_id', $site->id));
            } elseif (!$site->is_primary) {
                continue; // unscoped table would leak other sites' rows
            }
            $rows = $query->get()->map(function ($row) use ($domain, $site) {
                $row = (array) $row;
                unset($row['password'], $row['remember_token']);
                if (array_key_exists('site_id', $row)) $row['site_id'] = null;
                foreach ($row as $k => $v) {
                    if (is_string($v)) $row[$k] = self::rewriteLinks($v, $domain, $site->domain);
                }
                return $row;
            })->all();
            if ($table === 'menus') $menuIds = array_column($rows, 'id');
            if ($table === 'products') $productIds = array_column($rows, 'id');
            if ($rows) $tables[$table] = $rows;
        }

        return [
            'arman_site_export' => 1,
            'exported_at' => now()->toIso8601String(),
            'domain' => $domain,
            'site' => ['name' => $site->name, 'domain' => $domain],
            'settings' => $settings,
            'tables' => $tables,
            // v15: this site's client-panel account (password HASH only).
            'client_account' => ClientAccount::exportForSite($site),
            'note' => 'فقط داده‌های همین سایت و حساب پنل مشتری همین سایت (فقط هش رمز)؛ بدون حساب ادمین سازنده، کلید API و اطلاعات پرداخت.',
        ];
    }

    /** Filament resources the limited customer panel actually uses. */
    private const CUSTOMER_RESOURCES = [
        'app/Filament/Resources/Orders/', 'app/Filament/Resources/Products/',
        'app/Filament/Resources/Categories/', 'app/Filament/Resources/Coupons/',
        'app/Filament/Resources/Pages/', 'app/Filament/Resources/ArticleResource/',
        'app/Filament/Resources/MediaResource.php', 'app/Filament/Resources/MediaResource/',
        // fix109: also registered in CustomerPanelProvider; without these
        // the customer panel fatals on a missing class in the exported zip.
        'app/Filament/Resources/AbandonedCarts/', 'app/Filament/Resources/Comments/',
        'app/Filament/Resources/ContactMessages/', 'app/Filament/Resources/UserSubscriptions/',
        'app/Filament/Resources/WalletTransactions/',
    ];

    /** Builder-only controllers excluded above; routes must not point at them. */
    private const EXCLUDED_CONTROLLERS = [
        'PageBuilderController', 'ProductCsvController', 'WordPressImportController',
        'DesignZoomLockController', 'AdminExportController', 'AnalyticsExportController',
    ];

    /** Runtime dirs a fresh Laravel install needs (zip keeps them via .gitignore). */
    public const STORAGE_DIRS = [
        'storage/app/public', 'storage/framework/cache/data',
        'storage/framework/sessions', 'storage/framework/views', 'storage/logs',
        'bootstrap/cache',
    ];

    /** Builder-only code that must never ship in the customer zip. */
    public static function isExcludedFromCustomerPackage(string $rel): bool
    {
        $rel = str_replace('\\', '/', $rel);
        if (str_ends_with($rel, '.env') || str_ends_with($rel, '.sqlite')
            || str_ends_with($rel, '.sqlite3')) return true;
        // fix111: stale framework caches (services/packages/config/routes)
        // reference builder-only providers (AdminPanelProvider) that are
        // not in the zip and fatal a fresh install; Laravel regenerates
        // them. Keep only the .gitignore placeholder.
        if (str_starts_with($rel, 'bootstrap/cache/')
            && $rel !== 'bootstrap/cache/.gitignore') return true;
        // fix109: copy-helper is registered by CustomerPanelProvider too.
        if ($rel === 'resources/views/filament/partials/copy-helper.blade.php') return false;
        foreach ([
            'app/Providers/Filament/AdminPanelProvider.php',
            'app/Filament/Pages/',          // projects, wizard, customizer, custom codes, modules...
            'app/Filament/Widgets/',
            'resources/views/filament/pages/',
            'resources/views/filament/widgets/',
            'resources/views/filament/partials/',
            'app/Support/ClientDelivery.php',
            'app/Support/SeoAudit.php', // builder SEO tool; seo data tables still export
            'app/Services/SiteTransfer.php',
            'app/Console/Commands/DemoCommand.php',
            'app/Console/Commands/ExportSiteCommand.php',
            'app/Console/Commands/ImportSiteCommand.php',
            'app/Console/Commands/MakeArmanBlockCommand.php',
            'app/Console/Commands/MakeArmanModuleCommand.php',
            'app/Console/Commands/MakeArmanThemeCommand.php',
            'app/Console/Commands/ProfileCommand.php',
            'app/Http/Controllers/AdminExportController.php',
            'app/Http/Controllers/Admin/',
            'app/Http/Controllers/AnalyticsExportController.php',
        ] as $prefix) {
            if ($rel === $prefix || str_starts_with($rel, $prefix)) return true;
        }
        if (str_starts_with($rel, 'app/Filament/Resources/')) {
            foreach (self::CUSTOMER_RESOURCES as $allowed) {
                if ($rel === $allowed || str_starts_with($rel, $allowed)) return false;
            }
            return true; // every other resource is builder-admin only
        }
        return false;
    }

    /** Customer-package bootstrap/providers.php: no builder admin panel. */
    public static function customerProvidersFile(string $original): string
    {
        $out = preg_replace('/^.*AdminPanelProvider::class,?\R?/m', '', $original) ?? $original;
        return str_contains($out, 'CustomerPanelProvider') ? $out : $original;
    }

    /** Customer-package bootstrap/app.php: /admin redirects to /customer. */
    public static function customerBootstrapAppFile(string $original): string
    {
        $out = str_replace(
            '$middleware->web(append: [ResolveSite::class,',
            '$middleware->web(append: [\\App\\Http\\Middleware\\CustomerPackageGuard::class, ResolveSite::class,',
            $original);
        $out = str_replace("url('/admin/login')", "url('/customer/login')", $out);
        return $out;
    }

    /**
     * Customer-package routes: builder-only controllers are not in the zip,
     * so routes pointing at them become a redirect to /customer (the guard
     * middleware already redirects /admin and /builder there).
     */
    public static function customerRoutesFile(string $original): string
    {
        $out = $original;
        // fix111: audit every App\ class the route file imports against
        // what actually ships in the zip (file exists + not excluded, or
        // generated into the zip). Anything else — builder-only or simply
        // missing, e.g. a CommerceController that is not in the package —
        // becomes a redirect instead of a fatal missing-class route.
        if (preg_match_all('/^use\s+(App\\\\[A-Za-z0-9_\\\\]+)(?:\s+as\s+(\w+))?;\R?/m', $out, $uses, PREG_SET_ORDER)) {
            foreach ($uses as $use) {
                $class = $use[1];
                $alias = ($use[2] ?? '') !== '' ? $use[2]
                    : substr($class, strrpos($class, '\\') + 1);
                $rel = 'app/'.str_replace('\\', '/', substr($class, 4)).'.php';
                $ships = $rel === 'app/Http/Middleware/CustomerPackageGuard.php'
                    || (is_file(base_path($rel))
                        && !self::isExcludedFromCustomerPackage($rel));
                if ($ships) continue;
                $out = str_replace($use[0], '', $out);
                $fqcn = preg_quote($class, '/');
                $out = preg_replace(
                    '/\[\s*(?<![A-Za-z0-9_])\\\\?(?:'.$fqcn.'|'.preg_quote($alias, '/').')::class\s*,\s*\'[^\']+\'\s*\]/',
                    "fn () => redirect('/customer')", $out) ?? $out;
                $out = preg_replace(
                    '/(?<![A-Za-z0-9_])\\\\?(?:'.$fqcn.'|'.preg_quote($alias, '/').')::class/',
                    "fn () => redirect('/customer')", $out) ?? $out;
            }
        }
        // Belt and braces for the known builder-only controller names.
        $names = implode('|', self::EXCLUDED_CONTROLLERS);
        $out = preg_replace('/^use [^;]*(?:'.$names.');\R?/m', '', $out) ?? $out;
        $out = preg_replace(
            '/\[\s*\\\\?(?:App\\\\Http\\\\Controllers\\\\(?:Admin\\\\)?)?(?:'.$names.')::class\s*,\s*\'[^\']+\'\s*\]/',
            "fn () => redirect('/customer')", $out) ?? $out;
        return preg_replace('/\\\\?(?:App\\\\Http\\\\Controllers\\\\(?:Admin\\\\)?)?(?:'.$names.')::class/',
            "fn () => redirect('/customer')", $out) ?? $out;
    }

    /** Guard middleware generated only inside the customer zip. */
    public static function customerGuardMiddleware(): string
    {
        return <<<'PHP'
<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Customer package: the builder admin panel does not exist here. */
class CustomerPackageGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin', 'admin/*', 'builder', 'builder/*')) {
            return redirect('/customer');
        }
        return $next($request);
    }
}
PHP;
    }

    /** Build the standalone zip; returns its absolute path. */
    public static function exportZip(Site $site, string $domain): string
    {
        $domain = self::normalizeDomain($domain);
        self::applyDomain($site, $domain);
        $site->refresh();
        $data = self::siteData($site, $domain);

        $dir = storage_path('app/exports');
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $zipPath = $dir.'/site-'.$domain.'-'.now()->format('Ymd-His').'.zip';
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('ساخت فایل زیپ ممکن نشد.');
        }

        $root = base_path();
        foreach (['app', 'bootstrap', 'config', 'database', 'public', 'resources', 'routes'] as $folder) {
            self::addFolder($zip, $root.'/'.$folder, $folder);
        }
        foreach (['artisan', 'composer.json', 'composer.lock', 'package.json', 'package-lock.json', 'vite.config.js', 'README.md'] as $file) {
            if (is_file($root.'/'.$file)) $zip->addFile($root.'/'.$file, $file);
        }
        // Media files of this site only.
        foreach ($data['tables']['media'] ?? [] as $media) {
            $path = ltrim((string) ($media['path'] ?? ''), '/');
            $file = storage_path('app/public/'.$path);
            if ($path && is_file($file)) {
                $zip->addFile($file, 'storage/app/public/'.$path);
            }
        }
        // Customer package wiring: no builder admin panel, /admin -> /customer.
        $providers = $root.'/bootstrap/providers.php';
        if (is_file($providers)) {
            $zip->addFromString('bootstrap/providers.php',
                self::customerProvidersFile((string) file_get_contents($providers)));
        }
        $bootstrapApp = $root.'/bootstrap/app.php';
        if (is_file($bootstrapApp)) {
            $zip->addFromString('bootstrap/app.php',
                self::customerBootstrapAppFile((string) file_get_contents($bootstrapApp)));
        }
        $zip->addFromString('app/Http/Middleware/CustomerPackageGuard.php',
            self::customerGuardMiddleware());
        // fix109: runtime dirs Laravel needs on a fresh host.
        foreach (self::STORAGE_DIRS as $dir) {
            $zip->addEmptyDir($dir);
            $zip->addFromString($dir.'/.gitignore', "*\n!.gitignore\n");
        }
        $zip->addFromString('data/site-data.json',
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $zip->addFromString('.env.example', self::envExample($domain));
        $zip->addFromString('INSTALL-fa.md', self::installGuide($domain, (string) $site->name));
        $zip->close();
        return $zipPath;
    }

    private static function addFolder(ZipArchive $zip, string $path, string $prefix): void
    {
        if (!is_dir($path)) return;
        $skip = ['vendor', 'node_modules', '.git', 'storage'];
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($it as $file) {
            $rel = $prefix.'/'.str_replace('\\', '/', substr($file->getPathname(), strlen($path) + 1));
            $parts = explode('/', $rel);
            if (array_intersect($parts, $skip)) continue;
            if ($rel === 'public/storage' || $rel === 'public/hot' || str_ends_with($rel, '.env')) continue;
            if (self::isExcludedFromCustomerPackage($rel)) continue;
            if ($rel === 'bootstrap/providers.php' || $rel === 'bootstrap/app.php') continue; // transformed copies added in exportZip
            if ($file->isDir()) { $zip->addEmptyDir($rel); continue; }
            if ($file->isLink()) continue;
            if (str_starts_with($rel, 'routes/') && str_ends_with($rel, '.php')) {
                $zip->addFromString($rel,
                    self::customerRoutesFile((string) file_get_contents($file->getPathname())));
                continue;
            }
            $zip->addFile($file->getPathname(), $rel);
        }
    }

    private static function envExample(string $domain): string
    {
        return <<<ENV
APP_NAME=Arman
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://{$domain}
APP_TIMEZONE=Asia/Tehran
APP_LOCALE=fa
APP_FALLBACK_LOCALE=fa

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
MAIL_MAILER=log

ADMIN_NAME=
ADMIN_EMAIL=
ADMIN_PASSWORD=

ENV;
    }

    private static function installGuide(string $domain, string $name): string
    {
        return <<<MD
# نصب سایت {$name} روی سرور مشتری

دامنه این بسته: **{$domain}** — شامل سایت (بک‌اند و فرانت‌اند)، دیتابیس همین سایت و پنل مدیریت محدود کاربر (`/customer`). پنل سازنده داخل این بسته نیست.

## قدم‌ها
1. زیپ را روی سرور Extract کنید و دامنه {$domain} را به پوشه `public` وصل کنید (Document Root = public).
2. PHP 8.4 و MySQL آماده کنید؛ یک دیتابیس خالی بسازید.
3. فایل `.env.example` را به `.env` کپی کنید و اطلاعات دیتابیس را پر کنید (APP_URL از قبل روی https://{$domain} ست شده). حساب پنل مشتری داخل خود بسته است و نیازی به ساخت مدیر نیست؛ اگر `arman:install` نام/ایمیل/رمز مدیر خواست، همان اطلاعات صاحب سایت را بدهید.
4. دستورها را اجرا کنید:

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan arman:install --migrate
php artisan arman:import-site-data data/site-data.json
php artisan storage:link
php artisan optimize
```

5. بعد از نصب، `ADMIN_PASSWORD` را از `.env` حذف کنید.
6. ورود به پنل مدیریت محدود سایت: https://{$domain}/customer با همان نام کاربری و رمزی که سازنده سایت در پنل خودش برای این سایت تعیین کرده است.
   مسیر `/admin` در این بسته وجود ندارد و به پنل مشتری هدایت می‌شود.
7. مرچنت پرداخت و کلیدهای API عمداً داخل زیپ نیستند؛ روی سرور مشتری دوباره واردشان کنید.
MD;
    }

    /** Import data/site-data.json on the customer server. */
    public static function importData(array $data): array
    {
        if (($data['arman_site_export'] ?? null) !== 1) {
            throw new InvalidArgumentException('قالب فایل داده سایت معتبر نیست.');
        }
        $summary = ['settings' => 0, 'rows' => 0];
        foreach ((array) ($data['settings'] ?? []) as $key => $row) {
            if (preg_match(self::SECRET_PATTERN, (string) $key)) continue;
            if (in_array($key, Setting::ENCRYPTED_KEYS, true)) continue;
            Setting::set((string) $key, is_array($row) ? ($row['value'] ?? null) : $row,
                is_array($row) ? (string) ($row['group'] ?? 'general') : 'general');
            $summary['settings']++;
        }
        foreach (self::TABLES as $table) {
            $rows = $data['tables'][$table] ?? null;
            if (!is_array($rows) || !Schema::hasTable($table)) continue;
            $columns = Schema::getColumnListing($table);
            foreach ($rows as $row) {
                if (!is_array($row)) continue;
                $row = array_intersect_key($row, array_flip($columns));
                unset($row['password'], $row['remember_token']);
                if (array_key_exists('site_id', $row)) $row['site_id'] = null;
                if (isset($row['id'])) {
                    DB::table($table)->updateOrInsert(['id' => $row['id']], $row);
                } else {
                    DB::table($table)->insert($row);
                }
                $summary['rows']++;
            }
        }
        $site = Schema::hasTable('sites') ? Site::primary() : null;
        if (isset($data['domain']) && $site) {
            $domain = self::normalizeDomain((string) $data['domain']);
            // The imported site takes over its domain: clear it from any
            // other site row first, or the unique index rejects the save
            // (e.g. re-importing into a builder that still lists the site).
            if ($domain) {
                Site::where('domain', $domain)->whereKeyNot($site->getKey())
                    ->update(['domain' => null]);
            }
            $site->forceFill(['domain' => $domain])->save();
        }
        // v15: recreate this site's client-panel account (hash from zip).
        if (is_array($data['client_account'] ?? null)) {
            if (ClientAccount::import($data['client_account'], $site)) $summary['client_account'] = 1;
        }
        return $summary;
    }
}
