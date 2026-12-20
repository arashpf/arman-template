<?php
namespace App\Jobs;
use App\Services\BackupService;
use App\Support\ActivityLogger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Queued site backup (v5). BackupService::create() zips the database +
 * uploads and can take a while on large sites, so the panel/scheduler
 * should dispatch this instead of blocking a web request:
 *
 *   CreateSiteBackup::dispatch($userId)->onQueue('backups');
 *
 * Only one backup runs at a time (uniqueId); a second dispatch while one
 * is queued/running is dropped by the queue's unique lock when the
 * store supports it, and is harmless otherwise (timestamped filenames).
 */
class CreateSiteBackup implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 900;

    public function __construct(public ?int $userId = null)
    {
        $this->onQueue('backups');
    }

    public function uniqueId(): string
    {
        return 'arman-site-backup';
    }

    public function handle(): void
    {
        $path = BackupService::create();
        ActivityLogger::log('backup.created', null, basename($path));
    }
}
