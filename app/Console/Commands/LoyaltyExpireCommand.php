<?php
namespace App\Console\Commands;

use App\Services\Commerce\LoyaltyService;
use Illuminate\Console\Command;

/** php artisan arman:loyalty-expire [--report] */
class LoyaltyExpireCommand extends Command
{
    protected $signature = 'arman:loyalty-expire {--report : Only report expiring/expired lots}';
    protected $description = 'Expire due loyalty points (unspent remainder only) with ledger rows';

    public function handle(): int
    {
        if ($this->option('report')) {
            $soon = LoyaltyService::expiringSoon(30);
            $this->info('در آستانه انقضا (۳۰ روز): '.$soon->count().' دسته، '
                .$soon->sum('remaining_points').' امتیاز');
            foreach ($soon->take(20) as $lot) {
                $this->line(' - '.($lot->user?->email ?? $lot->user_id).': '
                    .$lot->remaining_points.' امتیاز تا '.$lot->expires_at?->format('Y-m-d'));
            }
            $this->info('منقضی‌شده تاکنون: '.LoyaltyService::expiredLots()->count().' ردیف');
            return self::SUCCESS;
        }
        $result = LoyaltyService::expireDue();
        $this->info("انقضا انجام شد: {$result['lots']} دسته، {$result['points']} امتیاز، {$result['users']} کاربر.");
        return self::SUCCESS;
    }
}
