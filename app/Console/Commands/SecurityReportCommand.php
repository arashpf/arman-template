<?php
namespace App\Console\Commands;

use App\Models\SecurityEvent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/** php artisan arman:security-report [--hours=24] */
class SecurityReportCommand extends Command
{
    protected $signature = 'arman:security-report {--hours=24 : Report window in hours}';
    protected $description = 'Summarize recent security events (open criticals first)';

    public function handle(): int
    {
        if (!Schema::hasTable('security_events')) {
            $this->info('جدول رویداد امنیتی هنوز ساخته نشده است (مایگریشن v7).');
            return self::SUCCESS;
        }
        $since = now()->subHours(max(1, (int) $this->option('hours')));
        $openCritical = SecurityEvent::withoutGlobalScopes()
            ->where('severity', 'critical')->whereNull('acknowledged_at')->count();
        $this->info("رویدادهای بحرانی باز: {$openCritical}");
        $rows = SecurityEvent::withoutGlobalScopes()->where('created_at', '>=', $since)
            ->selectRaw('type, severity, COUNT(*) as total')
            ->groupBy('type', 'severity')->orderByDesc('total')->limit(20)->get();
        foreach ($rows as $row) {
            $this->line(" - {$row->type} [{$row->severity}]: {$row->total}");
        }
        if ($rows->isEmpty()) $this->info('در این بازه رویدادی ثبت نشده است.');
        return self::SUCCESS;
    }
}
