<?php
namespace App\Services\Performance;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Cheap performance-health snapshot for the admin dashboard (v5).
 * Only indexed COUNT(*) / SUM(size) queries and config reads — no table
 * scans over content bodies, no directory walks (upload size comes from
 * the media table's `size` column). Every probe is guarded so the panel
 * renders before/without the v5 migration.
 */
class PerformanceHealth
{
    /** Tables counted on the dashboard, with Persian labels. */
    private const COUNTED = [
        'articles' => 'مقالات', 'products' => 'محصولات', 'pages' => 'برگه‌ها',
        'orders' => 'سفارش‌ها', 'leads' => 'سرنخ‌ها', 'media' => 'رسانه‌ها',
        'comments' => 'دیدگاه‌ها', 'users' => 'کاربران',
        'wallet_transactions' => 'تراکنش کیف پول', 'gift_cards' => 'کارت هدیه',
    ];

    /** @return array<string,mixed> */
    public static function snapshot(): array
    {
        return [
            'counts' => self::counts(),
            'cache' => self::cacheStatus(),
            'queue' => self::queueStatus(),
            'uploads' => self::uploadStatus(),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'debug' => (bool) config('app.debug'),
            // V8: performance budgets + slow-spot report.
            'budgets' => self::budgetReport(),
            'slow' => self::slowReport(),
        ];
    }

    /** @return array<int,array{table:string,label:string,count:int}> */
    public static function counts(): array
    {
        $rows = [];
        foreach (self::COUNTED as $table => $label) {
            try {
                if (!Schema::hasTable($table)) continue;
                $rows[] = ['table' => $table, 'label' => $label, 'count' => (int) DB::table($table)->count()];
            } catch (Throwable) {
            }
        }
        return $rows;
    }

    /** @return array{store:string,reachable:bool,versions:array<string,int>} */
    public static function cacheStatus(): array
    {
        $reachable = false;
        try {
            Cache::put('arman.v5.health.probe', 1, 10);
            $reachable = Cache::get('arman.v5.health.probe') === 1;
        } catch (Throwable) {
        }
        return [
            'store' => (string) config('cache.default'),
            'reachable' => $reachable,
            'versions' => PublicPageCache::versions(),
        ];
    }

    /** @return array{connection:string,pending:?int,failed:?int} */
    public static function queueStatus(): array
    {
        $pending = null;
        $failed = null;
        try {
            if (Schema::hasTable('jobs')) $pending = (int) DB::table('jobs')->count();
        } catch (Throwable) {
        }
        try {
            if (Schema::hasTable('failed_jobs')) $failed = (int) DB::table('failed_jobs')->count();
        } catch (Throwable) {
        }
        return [
            'connection' => (string) config('queue.default'),
            'pending' => $pending,
            'failed' => $failed,
        ];
    }

    /** @return array{files:?int,bytes:?int,human:string} */
    public static function uploadStatus(): array
    {
        $files = null;
        $bytes = null;
        try {
            if (Schema::hasTable('media')) {
                $files = (int) DB::table('media')->count();
                if (Schema::hasColumn('media', 'size')) {
                    $bytes = (int) DB::table('media')->sum('size');
                }
            }
        } catch (Throwable) {
        }
        return ['files' => $files, 'bytes' => $bytes, 'human' => self::humanBytes($bytes)];
    }

    /**
     * Performance budgets (v8): each budget is ok|warn|fail with the
     * measured value, the limit and a Persian hint. Limits come from
     * config arman.v8.performance.budgets.
     * @return array<int,array{key:string,label:string,value:mixed,limit:mixed,status:string,hint:string}>
     */
    public static function budgetReport(): array
    {
        $budgets = (array) config('arman.v8.performance.budgets', []);
        $queue = self::queueStatus();
        $uploads = self::uploadStatus();
        $counts = collect(self::counts())->keyBy('table');
        $check = function (string $key, string $label, mixed $value, mixed $limit, string $hint, bool $warnOnly = false): array {
            $status = 'ok';
            if ($value !== null && $limit !== null && $value > $limit) {
                $status = $warnOnly ? 'warn' : 'fail';
            }
            return ['key' => $key, 'label' => $label, 'value' => $value,
                'limit' => $limit, 'status' => $status, 'hint' => $hint];
        };
        return [
            $check('queue_pending', 'صف پردازش در انتظار', $queue['pending'],
                (int) ($budgets['queue_pending_max'] ?? 500),
                'Worker صف را بررسی کنید؛ صف بزرگ یعنی ایمیل/وب‌هوک عقب افتاده است.'),
            $check('failed_jobs', 'Jobهای ناموفق', $queue['failed'],
                (int) ($budgets['failed_jobs_max'] ?? 0),
                'Jobهای ناموفق را در پنل/لاگ بررسی و علت را رفع کنید.'),
            $check('uploads_bytes', 'حجم آپلودها (بایت)', $uploads['bytes'],
                (int) ($budgets['uploads_bytes_max'] ?? 5368709120),
                'رسانه‌های قدیمی را پاک یا به فضای ابری منتقل کنید.', warnOnly: true),
            $check('orders_rows', 'ردیف‌های سفارش', $counts->get('orders')['count'] ?? null,
                (int) ($budgets['orders_rows_warn'] ?? 100000),
                'گزارش‌ها را بازه‌ای بگیرید و ایندکس‌ها را نگه دارید.', warnOnly: true),
            $check('cache_reachable', 'کش در دسترس', self::cacheStatus()['reachable'] ? 1 : 0, 1,
                'کش پاسخ نمی‌دهد؛ صفحات بدون کش کند می‌شوند.'),
            $check('debug_off', 'حالت Debug خاموش', config('app.debug') ? 1 : 0, 0,
                'در محیط واقعی APP_DEBUG باید خاموش باشد.'),
        ];
    }

    /**
     * Slow-spot report (v8): biggest counted tables, queue pressure and
     * concrete recommendations. Cheap indexed counts only.
     * @return array{largest_tables:array,queue:array,recommendations:string[]}
     */
    public static function slowReport(): array
    {
        $counts = self::counts();
        usort($counts, fn ($a, $b) => $b['count'] <=> $a['count']);
        $queue = self::queueStatus();
        $recommendations = [];
        foreach (self::budgetReport() as $budget) {
            if ($budget['status'] !== 'ok') $recommendations[] = $budget['label'].': '.$budget['hint'];
        }
        if (($queue['pending'] ?? 0) > 0 && config('queue.default') === 'sync') {
            $recommendations[] = 'صف روی sync است؛ برای سایت واقعی Worker صف (database/redis) فعال کنید.';
        }
        if (!config('arman.v8.performance.lazy_modules')) {
            $recommendations[] = 'بارگذاری تنبل ماژول‌های ZIP (lazy) خاموش است؛ برای ماژول‌های کم‌کاربرد در مانیفست lazy:true بگذارید و ARMAN_V8_LAZY_MODULES را فعال کنید.';
        }
        return [
            'largest_tables' => array_slice($counts, 0, 5),
            'queue' => $queue,
            'cache_versions' => PublicPageCache::versions(),
            'recommendations' => array_values(array_unique($recommendations)),
        ];
    }

    public static function humanBytes(?int $bytes): string
    {
        if ($bytes === null) return '—';
        $units = ['بایت', 'کیلوبایت', 'مگابایت', 'گیگابایت'];
        $value = (float) $bytes;
        $i = 0;
        while ($value >= 1024 && $i < count($units) - 1) {
            $value /= 1024;
            $i++;
        }
        return \App\Support\Persian::digits(number_format($value, $i === 0 ? 0 : 1)).' '.$units[$i];
    }
}
