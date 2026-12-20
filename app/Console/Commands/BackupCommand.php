<?php
namespace App\Console\Commands;
use App\Support\Operations\BackupManager;
use Illuminate\Console\Command;
class BackupCommand extends Command
{
    protected $signature = 'arman:backup {--verify= : فقط راستی‌آزمایی بکاپ نام‌برده} {--test-restore= : بازگردانی آزمایشی بکاپ نام‌برده بدون دست‌کاری داده زنده}';
    protected $description = 'ساخت بکاپ با checksum، راستی‌آزمایی و بازگردانی آزمایشی';
    public function handle(): int
    {
        if ($name = $this->option('verify')) {
            $result = BackupManager::verify($name);
            foreach ($result['problems'] as $problem) $this->warn($problem);
            $this->info($result['ok'] ? 'بکاپ سالم است.' : 'بکاپ مشکل دارد.');
            return $result['ok'] ? self::SUCCESS : self::FAILURE;
        }
        if ($name = $this->option('test-restore')) {
            $result = BackupManager::testRestore($name);
            foreach ($result['problems'] as $problem) $this->warn($problem);
            $this->info("بازگردانی آزمایشی: {$result['files']} فایل، ".($result['tables'] ?? '—').' جدول');
            return $result['ok'] ? self::SUCCESS : self::FAILURE;
        }
        $path = BackupManager::create();
        $this->info('بکاپ ساخته شد: '.$path);
        $this->line('checksum: '.BackupManager::sidecarPath($path));
        return self::SUCCESS;
    }
}
