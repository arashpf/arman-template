<?php
namespace App\Console\Commands;
use App\Support\Operations\BackupManager;
use App\Services\UpdateChecker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
class UpdateCommand extends Command
{
    protected $signature = 'arman:update {--check : فقط بررسی نسخه جدید} {--pull : دریافت کد جدید با git pull} {--force : بدون پرسش تأیید} {--rollback-on-failure : در صورت شکست مایگریشن، بازگشت کد به کامیت قبلی}';
    protected $description = 'به‌روزرسانی آرمان با بکاپ قبل از اجرا (فقط CLI)';
    public function handle(): int
    {
        $this->info('نسخه فعلی: '.UpdateChecker::currentVersion());
        $latest = UpdateChecker::latestVersion(fresh: true);
        $this->info('آخرین نسخه منتشرشده: '.($latest ?? 'نامشخص (دسترسی به GitHub ممکن نشد)'));
        if ($this->option('check')) return self::SUCCESS;
        if (!$this->option('force') && !$this->confirm('به‌روزرسانی اجرا شود؟ قبل از آن بکاپ گرفته می‌شود.', false)) {
            return self::SUCCESS;
        }
        $backup = BackupManager::create();
        $this->info('بکاپ قبل از به‌روزرسانی: '.$backup);
        $verify = BackupManager::verify($backup);
        if (!$verify['ok']) {
            $this->error('راستی‌آزمایی بکاپ قبل از به‌روزرسانی ناموفق بود؛ به‌روزرسانی لغو شد.');
            return self::FAILURE;
        }
        $previousHead = null;
        if ($this->option('pull')) {
            if (!is_dir(base_path('.git'))) {
                $this->error('پوشه .git وجود ندارد؛ کد جدید را دستی دریافت کنید.');
                return self::FAILURE;
            }
            $dirty = Process::path(base_path())->run(['git', 'status', '--porcelain']);
            if (trim($dirty->output()) !== '') {
                $this->error('درخت کاری تمیز نیست (تغییر کامیت‌نشده دارید)؛ ابتدا کامیت یا stash کنید.');
                return self::FAILURE;
            }
            $head = Process::path(base_path())->run(['git', 'rev-parse', 'HEAD']);
            $previousHead = trim($head->output()) ?: null;
            $result = Process::path(base_path())->run(['git', 'pull', '--ff-only']);
            $this->line($result->output().$result->errorOutput());
            if (!$result->successful()) return self::FAILURE;
            $this->warn('اگر وابستگی‌ها تغییر کرده‌اند، composer install و npm run build را دستی اجرا کنید.');
        }
        $migrateCode = $this->call('migrate', ['--force' => true]);
        if ($migrateCode !== self::SUCCESS) {
            $this->error('مایگریشن ناموفق بود.');
            if ($this->option('rollback-on-failure') && $previousHead) {
                $this->warn('بازگشت کد به کامیت قبلی: '.$previousHead);
                Process::path(base_path())->run(['git', 'reset', '--hard', $previousHead]);
                $this->warn('برای بازگردانی داده: php artisan arman:restore '.basename($backup));
            } else {
                $this->warn('برای بازگشت: git reset --hard '.($previousHead ?? 'HEAD@{1}')
                    .' و php artisan arman:restore '.basename($backup));
            }
            return self::FAILURE;
        }
        $this->call('optimize:clear');
        $this->info('به‌روزرسانی کامل شد.');
        return self::SUCCESS;
    }
}
