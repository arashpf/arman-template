<?php
namespace App\Console\Commands;
use App\Support\Operations\BackupManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
/**
 * Periodic backup with checksum + retention + verification of the new
 * backup. Schedule (already in routes/console.php):
 *   Schedule::command('arman:backup-scheduled --keep=14')->dailyAt('02:00');
 */
class ScheduledBackupCommand extends Command
{
    protected $signature = 'arman:backup-scheduled {--keep=14 : تعداد بکاپ آخر که نگه داشته شود}';
    protected $description = 'بکاپ دوره‌ای با checksum، راستی‌آزمایی و حذف بکاپ‌های قدیمی';

    public function handle(): int
    {
        $keep = max(1, (int) $this->option('keep'));
        $path = BackupManager::create();
        $this->info('بکاپ ساخته شد: '.$path);
        $verify = BackupManager::verify($path);
        if (!$verify['ok']) {
            foreach ($verify['problems'] as $problem) $this->error($problem);
            return self::FAILURE;
        }
        $pruned = BackupManager::prune($keep);
        if ($pruned) $this->line("{$pruned} بکاپ قدیمی حذف شد (نگهداری {$keep} بکاپ آخر).");
        try { Cache::forever('arman.scheduler.heartbeat', now()->timestamp); } catch (\Throwable) {}
        return self::SUCCESS;
    }
}
