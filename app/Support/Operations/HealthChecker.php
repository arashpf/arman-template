<?php
namespace App\Support\Operations;

use App\Models\InstalledModule;
use App\Services\Modules\ModuleLoader;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Deep operational health checks (v6) for the super-admin SystemStatus
 * page and `php artisan arman:health`.
 *
 * Every check returns [key,label,status(ok|warn|fail),detail] and never
 * includes a secret value — only presence booleans. Checks are cheap and
 * read-only (cache probe uses a short-lived key).
 */
class HealthChecker
{
    /** @return array{status:string,checks:array<int,array{key:string,label:string,status:string,detail:string}>} */
    public static function run(): array
    {
        $checks = [];
        $add = function (string $key, string $label, string $status, string $detail) use (&$checks): void {
            $checks[] = compact('key', 'label', 'status', 'detail');
        };

        // --- runtime ---
        $add('php', 'نسخه PHP', version_compare(PHP_VERSION, '8.2.0', '>=')
            ? (version_compare(PHP_VERSION, '8.3.0', '>=') ? 'ok' : 'warn') : 'fail',
            PHP_VERSION.' (حداقل 8.2)');
        $missing = array_values(array_filter(
            ['pdo', 'mbstring', 'openssl', 'zip', 'json', 'fileinfo', 'dom', 'curl'],
            fn ($ext) => !extension_loaded($ext)
        ));
        $add('extensions', 'افزونه‌های PHP', $missing === [] ? 'ok' : 'fail',
            $missing === [] ? 'همه افزونه‌های لازم فعال‌اند' : 'غیرفعال: '.implode('، ', $missing));
        $add('opcache', 'OPcache', function_exists('opcache_get_status') && @opcache_get_status(false)
            ? 'ok' : 'warn', function_exists('opcache_get_status') && @opcache_get_status(false)
            ? 'فعال' : 'غیرفعال یا در CLI قابل تشخیص نیست');
        $debug = (bool) config('app.debug');
        $env = (string) config('app.env');
        $add('debug', 'حالت اشکال‌زدایی', $debug && $env === 'production' ? 'fail' : ($debug ? 'warn' : 'ok'),
            'محیط: '.$env.' — debug: '.($debug ? 'روشن' : 'خاموش'));
        $add('app_key', 'کلید برنامه (APP_KEY)', filled(config('app.key')) ? 'ok' : 'fail',
            filled(config('app.key')) ? 'تنظیم شده (مقدار نمایش داده نمی‌شود)' : 'تنظیم نشده است!');
        $appUrl = (string) config('app.url');
        $add('app_url', 'نشانی برنامه', str_starts_with($appUrl, 'https://') || $env !== 'production' ? 'ok' : 'warn',
            $appUrl ?: 'تنظیم نشده');

        // --- database + migrations ---
        try {
            DB::connection()->getPdo();
            $driver = DB::connection()->getDriverName();
            $add('database', 'دیتابیس', 'ok', 'متصل ('.$driver.')');
            if (Schema::hasTable('migrations')) {
                $ran = DB::table('migrations')->count();
                $files = count(glob(database_path('migrations/*.php')) ?: []);
                $add('migrations', 'مایگریشن‌ها', $ran >= $files ? 'ok' : 'warn',
                    "اجرا شده: {$ran} از {$files} فایل".($ran < $files ? ' — php artisan migrate لازم است' : ''));
            }
        } catch (Throwable $e) {
            $add('database', 'دیتابیس', 'fail', 'اتصال ناموفق: '.SafeLogReader::redact($e->getMessage()));
        }

        // --- storage / disk / permissions ---
        foreach ([
            'storage' => storage_path(),
            'storage/app' => storage_path('app'),
            'storage/logs' => storage_path('logs'),
            'bootstrap/cache' => base_path('bootstrap/cache'),
        ] as $label => $path) {
            $writable = is_dir($path) && is_writable($path);
            $add('writable_'.$label, 'قابل نوشتن: '.$label, $writable ? 'ok' : 'fail',
                $writable ? 'قابل نوشتن' : 'وجود ندارد یا قابل نوشتن نیست');
        }
        $link = public_path('storage');
        $add('storage_link', 'لینک storage عمومی',
            is_link($link) || is_dir($link) ? 'ok' : 'warn',
            is_link($link) ? 'برقرار است' : 'برقرار نیست — php artisan storage:link');
        $free = @disk_free_space(storage_path());
        $total = @disk_total_space(storage_path());
        if ($free !== false && $total) {
            $percent = (int) round($free / $total * 100);
            $warn = (int) config('arman.health.disk_warn_percent', 15);
            $failAt = (int) config('arman.health.disk_fail_percent', 5);
            $add('disk', 'فضای دیسک', $percent <= $failAt ? 'fail' : ($percent <= $warn ? 'warn' : 'ok'),
                self::humanBytes($free).' آزاد از '.self::humanBytes($total)." ({$percent}٪)");
        }

        // --- cache ---
        try {
            $probe = 'arman.health.'.bin2hex(random_bytes(4));
            Cache::put($probe, 'ok', 10);
            $cacheOk = Cache::get($probe) === 'ok';
            Cache::forget($probe);
            $add('cache', 'کش', $cacheOk ? 'ok' : 'fail',
                'درایور: '.config('cache.default').($cacheOk ? ' — خواندن/نوشتن سالم' : ' — پاسخ نمی‌دهد'));
        } catch (Throwable $e) {
            $add('cache', 'کش', 'fail', SafeLogReader::redact($e->getMessage()));
        }

        // --- queue ---
        $queue = (string) config('queue.default');
        $pending = null; $failed = null;
        try {
            if (Schema::hasTable('jobs')) $pending = DB::table('jobs')->count();
            if (Schema::hasTable('failed_jobs')) $failed = DB::table('failed_jobs')->count();
        } catch (Throwable) {
        }
        $queueWarn = (int) config('arman.health.queue_warn_pending', 500);
        $add('queue', 'صف کارها',
            $queue === 'sync' ? 'warn' : (($pending !== null && $pending > $queueWarn) || ($failed ?? 0) > 0 ? 'warn' : 'ok'),
            'اتصال: '.$queue
            .($pending !== null ? " — در انتظار: {$pending}" : '')
            .($failed !== null ? " — ناموفق: {$failed}" : '')
            .($queue === 'sync' ? ' (sync یعنی ایمیل/وب‌هوک داخل درخواست اجرا می‌شود)' : ''));

        // --- scheduler heartbeat (set by arman:cleanup / backup) ---
        $heartbeat = null;
        try { $heartbeat = Cache::get('arman.scheduler.heartbeat'); } catch (Throwable) {}
        $add('scheduler', 'زمان‌بند (cron)',
            $heartbeat && $heartbeat > now()->subDay()->timestamp ? 'ok' : 'warn',
            $heartbeat ? 'آخرین اجرا: '.date('Y-m-d H:i', (int) $heartbeat)
                : 'هنوز ضربانی ثبت نشده — schedule:run را در cron بگذارید');

        // --- backup freshness ---
        $backups = BackupManager::list();
        if ($backups === []) {
            $add('backup', 'بکاپ', 'fail', 'هیچ بکاپی وجود ندارد');
        } else {
            $ageHours = (time() - (int) $backups[0]['modified']) / 3600;
            $warnHours = (int) config('arman.health.backup_warn_hours', 48);
            $add('backup', 'بکاپ', $ageHours > $warnHours ? 'warn' : 'ok',
                'آخرین: '.$backups[0]['name'].' ('.round($ageHours, 1).' ساعت پیش)'
                .(!empty($backups[0]['checksum']) ? ' — checksum دارد' : ' — بدون checksum'));
        }

        // --- modules ---
        try {
            if (Schema::hasTable('installed_modules')) {
                $active = InstalledModule::where('status', 'active')->count();
                $critical = InstalledModule::where('status', 'quarantined')->get()
                    ->filter(fn ($m) => $m->hasCriticalFindings())->count();
                $loaderErrors = ModuleLoader::errors();
                $add('modules', 'ماژول‌های ZIP',
                    $loaderErrors !== [] ? 'fail' : ($critical > 0 ? 'warn' : 'ok'),
                    "فعال: {$active} — قرنطینه با یافته بحرانی: {$critical}"
                    .($loaderErrors !== [] ? ' — خطای لودر: '.implode('، ', array_keys($loaderErrors)) : '')
                    .(!config('arman.modules.loader_enabled', true) ? ' — لودر خاموش است' : ''));
            }
        } catch (Throwable) {
        }

        // --- upload limits ---
        $add('uploads', 'سقف آپلود PHP', 'ok',
            'upload_max_filesize: '.ini_get('upload_max_filesize')
            .' — post_max_size: '.ini_get('post_max_size')
            .' — memory_limit: '.ini_get('memory_limit'));

        $status = collect($checks)->contains('status', 'fail') ? 'fail'
            : (collect($checks)->contains('status', 'warn') ? 'warn' : 'ok');
        return ['status' => $status, 'checks' => $checks];
    }

    public static function humanBytes(int|float $bytes): string
    {
        $units = ['بایت', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) { $bytes /= 1024; $i++; }
        return round($bytes, 1).' '.$units[$i];
    }
}
