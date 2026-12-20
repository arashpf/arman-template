<?php
namespace App\Console\Commands;
use App\Services\BackupService;
use App\Support\Operations\BackupManager;
use Illuminate\Console\Command;
class RestoreCommand extends Command
{
    protected $signature = 'arman:restore {file : نام یا مسیر فایل بکاپ} {--force : بدون پرسش تأیید} {--test : فقط بازگردانی آزمایشی، بدون بازنویسی داده زنده}';
    protected $description = 'بازگردانی بکاپ با راستی‌آزمایی checksum و بکاپ ایمنی (فقط CLI)';
    public function handle(): int
    {
        $file = $this->argument('file');
        $path = file_exists($file) ? $file : BackupService::pathFor(basename($file));
        if (!$path) { $this->error('فایل بکاپ پیدا نشد.'); return self::FAILURE; }

        $verify = BackupManager::verify($path);
        foreach ($verify['problems'] as $problem) $this->warn($problem);
        if ($verify['checksum_ok'] === false) {
            $this->error('checksum ناهم‌خوان است؛ بازگردانی لغو شد.');
            return self::FAILURE;
        }
        if ($this->option('test')) {
            $result = BackupManager::testRestore($path);
            foreach ($result['problems'] as $problem) $this->warn($problem);
            $this->info("بازگردانی آزمایشی: {$result['files']} فایل، ".($result['tables'] ?? '—').' جدول — داده زنده دست نخورد.');
            return $result['ok'] ? self::SUCCESS : self::FAILURE;
        }
        $this->warn('بازگردانی، دیتابیس و فایل‌های آپلودی فعلی را بازنویسی می‌کند.');
        if (!$this->option('force') && !$this->confirm('مطمئن هستید؟', false)) return self::SUCCESS;
        // Verified restore; BackupManager takes the safety backup itself.
        $safety = BackupManager::restore($path);
        $this->info('بکاپ ایمنی از وضعیت قبلی: '.$safety);
        $this->call('migrate', ['--force' => true]);
        $this->call('optimize:clear');
        $this->info('بازگردانی کامل شد.');
        return self::SUCCESS;
    }
}
