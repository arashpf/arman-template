<?php
namespace App\Console\Commands;
use App\Support\Operations\HealthChecker;
use Illuminate\Console\Command;
/**
 * Deep health check for cron/monitoring. Exit code 0 = ok/warn,
 * 1 = at least one failing check. Schedule suggestion (coordinator):
 *   Schedule::command('arman:health')->dailyAt('07:00');
 */
class HealthCommand extends Command
{
    protected $signature = 'arman:health {--json : خروجی JSON برای مانیتورینگ}';
    protected $description = 'بررسی سلامت عمیق سیستم (دیتابیس، دیسک، کش، صف، بکاپ، ماژول‌ها)';

    public function handle(): int
    {
        $report = HealthChecker::run();
        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_UNESCAPED_UNICODE));
        } else {
            foreach ($report['checks'] as $check) {
                $icon = ['ok' => '✅', 'warn' => '⚠️', 'fail' => '❌'][$check['status']] ?? '•';
                $this->line("{$icon} {$check['label']}: {$check['detail']}");
            }
            $this->info('وضعیت کلی: '.$report['status']);
        }
        return $report['status'] === 'fail' ? self::FAILURE : self::SUCCESS;
    }
}
