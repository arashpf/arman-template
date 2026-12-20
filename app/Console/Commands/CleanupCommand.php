<?php
namespace App\Console\Commands;
use App\Http\Middleware\GuestPageCache;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
/**
 * Housekeeping automation. The cart lives in the session (App\Support\Cart),
 * so "abandoned carts" are stale sessions; if a carts/abandoned_carts table
 * appears later (commerce v4) its expired rows are pruned too.
 * Schedule (coordinator, routes/console.php):
 *   Schedule::command('arman:cleanup')->dailyAt('03:30');
 */
class CleanupCommand extends Command
{
    protected $signature = 'arman:cleanup
        {--days=30 : حذف سشن/سبد رهاشده قدیمی‌تر از این تعداد روز}
        {--log-days=90 : نگهداری لاگ ورود و تحویل وب‌هوک (روز)}
        {--dry-run : فقط شمارش، بدون حذف}';
    protected $description = 'پاک‌سازی سبد/سشن رهاشده، لاگ‌های قدیمی و کش صفحات مهمان';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $logDays = max(7, (int) $this->option('log-days'));
        $dry = (bool) $this->option('dry-run');
        $report = [];

        // Stale sessions == abandoned session carts.
        if (Schema::hasTable('sessions')) {
            $cutoff = now()->subDays($days)->timestamp;
            $query = DB::table('sessions')->where('last_activity', '<', $cutoff);
            $report['sessions'] = $dry ? $query->count() : $query->delete();
        }

        // Future persistent-cart tables, pruned only when clearly expired.
        foreach (['abandoned_carts', 'carts'] as $table) {
            if (!Schema::hasTable($table)) continue;
            $query = DB::table($table);
            if (Schema::hasColumn($table, 'expires_at')) {
                $query->whereNotNull('expires_at')->where('expires_at', '<', now());
            } elseif (Schema::hasColumn($table, 'last_activity_at')) {
                // Commerce v4 abandoned_carts snapshot table.
                $query->where('last_activity_at', '<', now()->subDays($days));
            } elseif (Schema::hasColumn($table, 'updated_at')) {
                $query->where('updated_at', '<', now()->subDays($days));
                if (Schema::hasColumn($table, 'status')) {
                    $query->whereNotIn('status', ['converted', 'ordered', 'paid', 'completed']);
                }
            } else {
                continue;
            }
            $report[$table] = $dry ? $query->count() : $query->delete();
        }

        if (Schema::hasTable('login_attempts')) {
            $query = DB::table('login_attempts')->where('created_at', '<', now()->subDays($logDays));
            $report['login_attempts'] = $dry ? $query->count() : $query->delete();
        }
        if (Schema::hasTable('webhook_deliveries')) {
            $query = DB::table('webhook_deliveries')
                ->whereIn('status', ['delivered', 'failed'])
                ->where('created_at', '<', now()->subDays($logDays));
            $report['webhook_deliveries'] = $dry ? $query->count() : $query->delete();
        }

        // v6: read panel notifications, stale module-package backups and
        // leftover backup-test directories.
        if (Schema::hasTable('notifications')) {
            $keepDays = (int) config('arman.notifications.keep_read_days', 90);
            $query = DB::table('notifications')->whereNotNull('read_at')
                ->where('read_at', '<', now()->subDays($keepDays));
            $report['notifications'] = $dry ? $query->count() : $query->delete();
        }
        $moduleBackupRoot = (string) config('arman.modules.backup_path', storage_path('app/modules-backup'));
        $report['module_backups'] = self::pruneOldDirectories(
            $moduleBackupRoot, (int) config('arman.modules.backup_keep_days', 30), $dry);
        $report['backup_test'] = self::pruneOldDirectories(
            (string) config('arman.backup.test_restore_path', storage_path('app/backup-test')), 1, $dry);

        if (!$dry) {
            GuestPageCache::invalidate();
            try { \Illuminate\Support\Facades\Cache::forever('arman.scheduler.heartbeat', now()->timestamp); } catch (\Throwable) {}
        }

        foreach ($report as $table => $count) {
            $this->line("{$table}: {$count} رکورد ".($dry ? 'قابل حذف' : 'حذف شد'));
        }
        $this->info($dry ? 'حالت آزمایشی؛ چیزی حذف نشد.' : 'پاک‌سازی انجام شد و کش صفحات مهمان باطل شد.');
        return self::SUCCESS;
    }

    /** Delete sub-directories older than $days (module backups, backup tests). */
    private static function pruneOldDirectories(string $root, int $days, bool $dry): int
    {
        if (!is_dir($root)) return 0;
        $count = 0;
        foreach (glob($root.'/*', GLOB_ONLYDIR) ?: [] as $dir) {
            if (filemtime($dir) < now()->subDays(max(1, $days))->timestamp) {
                $count++;
                if (!$dry) \Illuminate\Support\Facades\File::deleteDirectory($dir);
            }
        }
        return $count;
    }
}
