<?php
namespace App\Console\Commands;

use App\Services\Commerce\SubscriptionService;
use App\Support\Modules;
use Illuminate\Console\Command;

/** php artisan arman:subscriptions-process [--reminder-days=3] */
class SubscriptionsProcessCommand extends Command
{
    protected $signature = 'arman:subscriptions-process {--reminder-days=3 : Remind this many days before period end}';
    protected $description = 'Remind, attempt due recurring charges (retry/backoff/grace, manual fallback) and expire lapsed subscriptions';

    public function handle(): int
    {
        if (!Modules::enabled('subscriptions')) {
            $this->info('ماژول اشتراک خاموش است؛ کاری انجام نشد.');
            return self::SUCCESS;
        }
        $result = SubscriptionService::processDue(max(0, (int) $this->option('reminder-days')));
        $this->info("یادآوری: {$result['reminded']}، شارژ موفق: ".($result['charged'] ?? 0)
            ."، ناموفق: ".($result['charge_failed'] ?? 0)."، دستی: ".($result['manual'] ?? 0)
            ."، منقضی‌شده: {$result['expired']}.");
        return self::SUCCESS;
    }
}
