<?php
namespace App\Services\Modules;

use App\Models\InstalledModule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Throwable;

/**
 * Controlled loader for activated ZIP modules (v6).
 *
 * Coordinator wiring (ONE line, AppServiceProvider::register):
 *     \App\Services\Modules\ModuleLoader::register($this->app);
 * Until that line exists, active packages stay inert (v5 behaviour).
 *
 * Manifest contract (manifest.json in the ZIP root):
 *   {
 *     "name": "ماژول نمونه", "slug": "sample-module", "version": "1.0.0",
 *     "core_version": "^6.0",
 *     "namespace": "ArmanModules\\SampleModule\\",
 *     "provider": "ArmanModules\\SampleModule\\SampleModuleServiceProvider",
 *     "autoload": {"psr-4": {"ArmanModules\\SampleModule\\": "src/"}},
 *     "routes": "routes/web.php",          // optional, loaded under web middleware
 *     "views": "resources/views",          // optional, namespace = slug
 *     "permissions": ["..."]               // informational, shown in panel
 *   }
 * The provider should extend Illuminate\Support\ServiceProvider and use
 * loadViewsFrom()/loadRoutesFrom() itself when it needs more control;
 * manifest routes/views are the simple path and are loaded here.
 * Module migrations are NEVER run automatically.
 *
 * Safety gates, in order, for every package:
 *  1. config kill switch (arman.modules.loader_enabled),
 *  2. status must be exactly "active" (quarantine/disabled never loads),
 *  3. recorded path must be modules/{slug} and resolve inside the
 *     modules root (realpath check, symlink escape refused),
 *  4. no critical scan findings,
 *  5. tree checksum must match the value recorded at activation
 *     (files changed afterwards => refuse + last_error),
 *  6. provider class must live under the manifest namespace and its
 *     file inside the package; autoload map paths must stay inside.
 * A failing module is skipped and reported (last_error + log); it never
 * takes the whole site down. Activation is still "trusting third-party
 * code with full application privileges" — the scan is a tripwire, not
 * a sandbox. There is no sandbox in PHP; do not activate unreviewed code.
 */
class ModuleLoader
{
    /** @var array<string,string> slug => error, for the panel/health page */
    private static array $errors = [];
    /** @var string[] slugs loaded in this process */
    private static array $loaded = [];
    /** @var array<string,InstalledModule> lazy modules deferred at boot (v8) */
    private static array $deferred = [];

    public static function register(Application $app): void
    {
        if (!config('arman.modules.loader_enabled', true)) return;
        try {
            if (!Schema::hasTable('installed_modules')) return;
            $modules = InstalledModule::where('status', InstalledModule::STATUS_ACTIVE)
                ->orderBy('slug')->get();
        } catch (Throwable) {
            return; // pre-install / DB down: core must still boot
        }
        foreach ($modules as $module) {
            try {
                // V8 lazy loading: manifest "lazy":true + config on =>
                // only the autoloader/views register at boot; provider and
                // routes load on ModuleLoader::loadLazy($slug). Callers
                // that need the module's routes must load it before the
                // route is matched (e.g. from a middleware/provider).
                if (config('arman.v8.performance.lazy_modules', false)
                    && !empty($module->manifest['lazy'])) {
                    self::load($app, $module, deferProvider: true);
                    self::$deferred[$module->slug] = $module;
                    continue;
                }
                self::load($app, $module);
                self::$loaded[] = $module->slug;
            } catch (Throwable $e) {
                self::$errors[$module->slug] = $e->getMessage();
                self::recordError($module, $e->getMessage());
            }
        }
    }

    /** @return string[] */
    public static function loaded(): array { return self::$loaded; }
    /** @return string[] slugs deferred by lazy loading (v8) */
    public static function deferred(): array { return array_keys(self::$deferred); }

    /** Load a deferred lazy module's provider/routes on demand (v8). */
    public static function loadLazy(string $slug): bool
    {
        if (in_array($slug, self::$loaded, true)) return true;
        $module = self::$deferred[$slug] ?? null;
        if (!$module) return false;
        try {
            self::load(app(), $module);
            unset(self::$deferred[$slug]);
            self::$loaded[] = $slug;
            return true;
        } catch (Throwable $e) {
            self::$errors[$slug] = $e->getMessage();
            self::recordError($module, $e->getMessage());
            return false;
        }
    }
    /** @return array<string,string> */
    public static function errors(): array { return self::$errors; }

    /**
     * Validate a package directory without executing it. Used by the
     * installer before/after activation (rollback trigger) and by tests.
     * @return string[] problems (empty = loadable)
     */
    public static function validatePackage(InstalledModule $module, ?string $dir = null): array
    {
        $problems = [];
        $dir ??= storage_path('app/'.$module->path);
        if (!is_dir($dir)) return ['پوشه ماژول یافت نشد.'];
        if ($module->hasCriticalFindings()) $problems[] = 'گزارش اسکن یافته بحرانی دارد.';

        $manifest = (array) $module->manifest;
        if (($manifest['slug'] ?? null) !== $module->slug) $problems[] = 'slug مانیفست با رکورد یکی نیست.';

        $namespace = trim((string) ($manifest['namespace'] ?? ''), '\\');
        $provider = trim((string) ($manifest['provider'] ?? ''), '\\');
        if ($provider !== '') {
            if ($namespace === '' || !str_starts_with($provider, $namespace.'\\')) {
                $problems[] = 'کلاس سرویس‌پروایدر باید زیر namespace اعلام‌شده در مانیفست باشد.';
            }
            $providerFile = self::classFile($module, $provider);
            if ($providerFile === null || !is_file($providerFile)) {
                $problems[] = 'فایل سرویس‌پروایدر داخل بسته یافت نشد.';
            } elseif (!self::isInside($providerFile, $dir)) {
                $problems[] = 'فایل سرویس‌پروایدر خارج از پوشه ماژول است.';
            } elseif (!self::fileDeclaresClass($providerFile, $provider)) {
                $problems[] = 'فایل سرویس‌پروایدر کلاس اعلام‌شده را تعریف نمی‌کند.';
            }
        }
        foreach (['routes', 'views'] as $key) {
            $relative = $manifest[$key] ?? null;
            if ($relative === null) continue;
            if (!is_string($relative) || !self::isSafeRelativePath($relative)) {
                $problems[] = "مسیر {$key} در مانیفست ناامن است.";
            } elseif (!file_exists($dir.'/'.$relative)) {
                $problems[] = "مسیر {$key} اعلام‌شده در بسته وجود ندارد: {$relative}";
            }
        }
        foreach ((array) data_get($manifest, 'autoload.psr-4', []) as $prefix => $path) {
            if (!is_string($path) || !self::isSafeRelativePath($path)) {
                $problems[] = 'مسیر autoload در مانیفست ناامن است.';
            }
        }
        return $problems;
    }

    /**
     * Deterministic tree hash (relative path + file sha256), sorted.
     *
     * fix48 (Windows): paths built with '/' under a storage_path() that
     * uses '\' produced mixed-separator pathnames, and a transiently
     * locked/unreadable file (antivirus scan right after extraction)
     * made hash_file() raise a warning that Laravel converted to an
     * ErrorException, crashing quarantine install. Now separators are
     * normalized to the OS form, hashing retries briefly and falls
     * back to reading the bytes, and a file that still cannot be read
     * returns null instead of crashing. Null is fail-closed at every
     * caller that matters: activate() refuses a null checksum, and
     * load() refuses an active module with no recorded checksum or a
     * null/mismatching recomputation. A quarantined package may carry
     * a null checksum; it can never activate until one computes.
     */
    public static function treeChecksum(string $dir): ?string
    {
        $dir = self::normalizePath($dir);
        if (!is_dir($dir)) return null;
        $files = [];
        foreach (File::allFiles($dir) as $file) {
            $relative = str_replace('\\', '/', $file->getRelativePathname());
            $hash = self::hashFile(self::normalizePath($file->getPathname()));
            if ($hash === null) return null;
            $files[$relative] = $hash;
        }
        ksort($files);
        return hash('sha256', json_encode($files, JSON_UNESCAPED_SLASHES));
    }

    /** OS-native separators, no trailing slash (except a root). */
    private static function normalizePath(string $path): string
    {
        $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, trim($path));
        $trimmed = rtrim($path, DIRECTORY_SEPARATOR);
        return $trimmed === '' ? $path : $trimmed;
    }

    /** sha256 of one file, tolerant of transient Windows locks. */
    private static function hashFile(string $path): ?string
    {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            clearstatcache(true, $path);
            if (is_file($path) && is_readable($path)) {
                $hash = @hash_file('sha256', $path);
                if (is_string($hash) && $hash !== '') return $hash;
                $bytes = @file_get_contents($path);
                if (is_string($bytes)) return hash('sha256', $bytes);
            }
            if ($attempt < 2) usleep(50_000); // let AV/indexer release the file
        }
        return null;
    }

    private static function load(Application $app, InstalledModule $module, bool $deferProvider = false): void
    {
        if ($module->path !== 'modules/'.$module->slug) {
            throw new \RuntimeException('مسیر ثبت‌شده ماژول فعال معتبر نیست.');
        }
        $root = (string) config('arman.modules.modules_path', storage_path('app/modules'));
        $dir = $root.'/'.$module->slug;
        $realRoot = realpath($root);
        $realDir = realpath($dir);
        if ($realRoot === false || $realDir === false || !self::isInside($realDir, $realRoot)) {
            throw new \RuntimeException('پوشه ماژول خارج از مسیر مجاز است.');
        }
        $problems = self::validatePackage($module, $realDir);
        if ($problems !== []) throw new \RuntimeException(implode(' ', $problems));

        if (config('arman.modules.verify_checksum', true)) {
            // Fail closed: an active module without a recorded checksum
            // (activation always records one) must not skip verification.
            if (!filled($module->checksum)) {
                throw new \RuntimeException('checksum ماژول ثبت نشده است؛ بارگذاری متوقف شد. ماژول را غیرفعال و دوباره فعال کنید.');
            }
            $actual = self::treeChecksum($realDir);
            if ($actual === null || !hash_equals((string) $module->checksum, $actual)) {
                throw new \RuntimeException('فایل‌های ماژول بعد از فعال‌سازی تغییر کرده‌اند (checksum ناهم‌خوان)؛ بارگذاری متوقف شد.');
            }
        }

        $manifest = (array) $module->manifest;
        self::registerAutoloader($module, $realDir);
        if ($deferProvider) {
            $views = $manifest['views'] ?? null;
            if (is_string($views) && is_dir($realDir.'/'.$views)) {
                View::addNamespace($module->slug, $realDir.'/'.$views);
            }
            return; // provider + routes deferred to loadLazy()
        }

        $views = $manifest['views'] ?? null;
        if (is_string($views) && is_dir($realDir.'/'.$views)) {
            View::addNamespace($module->slug, $realDir.'/'.$views);
        }
        $routes = $manifest['routes'] ?? null;
        if (is_string($routes) && is_file($realDir.'/'.$routes)) {
            Route::middleware('web')
                ->name('module.'.$module->slug.'.')
                ->group($realDir.'/'.$routes);
            // Routes registered after boot (activation in a running
            // process) need the name lookup rebuilt to be findable.
            Route::getRoutes()->refreshNameLookups();
        }
        $provider = trim((string) ($manifest['provider'] ?? ''), '\\');
        if ($provider !== '') {
            if (!class_exists($provider)) {
                throw new \RuntimeException('کلاس سرویس‌پروایدر ماژول بارگذاری نشد: '.$provider);
            }
            $app->register($provider);
        }
        if (filled($module->last_error)) {
            $module->forceFill(['last_error' => null])->saveQuietly();
        }
    }

    private static function registerAutoloader(InstalledModule $module, string $dir): void
    {
        $map = (array) data_get((array) $module->manifest, 'autoload.psr-4', []);
        $namespace = trim((string) $module->manifestValue('namespace', ''), '\\');
        if ($map === [] && $namespace !== '') {
            $map = [$namespace.'\\' => is_dir($dir.'/src') ? 'src/' : ''];
        }
        $prefixes = [];
        foreach ($map as $prefix => $path) {
            if (!is_string($path) || !self::isSafeRelativePath($path === '' ? '.' : $path)) continue;
            $prefixes[trim((string) $prefix, '\\').'\\'] = $dir.'/'.trim($path, '/');
        }
        if ($prefixes === []) return;
        spl_autoload_register(function (string $class) use ($prefixes, $dir): void {
            foreach ($prefixes as $prefix => $base) {
                if (!str_starts_with($class, $prefix)) continue;
                $relative = str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
                $file = rtrim($base, '/').'/'.$relative;
                // Never include anything outside the package directory.
                $real = realpath($file);
                if ($real !== false && self::isInside($real, $dir) && is_file($real)) {
                    require_once $real;
                }
                return;
            }
        });
    }

    /** Expected file for a provider class under the autoload map. */
    private static function classFile(InstalledModule $module, string $class): ?string
    {
        $dir = storage_path('app/'.$module->path);
        $map = (array) data_get((array) $module->manifest, 'autoload.psr-4', []);
        $namespace = trim((string) $module->manifestValue('namespace', ''), '\\');
        if ($map === [] && $namespace !== '') {
            $map = [$namespace.'\\' => is_dir($dir.'/src') ? 'src/' : ''];
        }
        foreach ($map as $prefix => $path) {
            $prefix = trim((string) $prefix, '\\').'\\';
            if (str_starts_with($class, $prefix)) {
                return $dir.'/'.trim((string) $path, '/').'/'
                    .str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
            }
        }
        return null;
    }

    /** Token-level check (no execution): file declares the expected class. */
    private static function fileDeclaresClass(string $file, string $class): bool
    {
        $code = (string) @file_get_contents($file);
        $short = substr($class, strrpos($class, '\\') + 1);
        try {
            $tokens = token_get_all($code, TOKEN_PARSE);
        } catch (Throwable) {
            return false;
        }
        foreach ($tokens as $i => $token) {
            if (is_array($token) && $token[0] === T_CLASS) {
                for ($j = $i + 1; $j < count($tokens); $j++) {
                    if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) {
                        return $tokens[$j][1] === $short;
                    }
                    if ($tokens[$j] === '{') break;
                }
            }
        }
        return false;
    }

    public static function isSafeRelativePath(string $path): bool
    {
        $path = str_replace('\\', '/', trim($path));
        return $path !== '' && !str_starts_with($path, '/')
            && !preg_match('#^[a-zA-Z]:/#', $path)
            && !in_array('..', explode('/', $path), true)
            && !str_contains($path, "\0");
    }

    private static function isInside(string $path, string $root): bool
    {
        $path = rtrim(str_replace('\\', '/', $path), '/');
        $root = rtrim(str_replace('\\', '/', $root), '/');
        return $path === $root || str_starts_with($path, $root.'/');
    }

    private static function recordError(InstalledModule $module, string $message): void
    {
        try {
            if (Schema::hasColumn('installed_modules', 'last_error')) {
                $module->forceFill(['last_error' => mb_substr($message, 0, 1000)])->saveQuietly();
            }
        } catch (Throwable) {
        }
        try {
            \Illuminate\Support\Facades\Log::error('Arman module failed to load', [
                'slug' => $module->slug, 'error' => $message,
            ]);
        } catch (Throwable) {
        }
    }
}
