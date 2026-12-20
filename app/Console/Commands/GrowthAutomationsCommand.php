<?php
namespace App\Console\Commands;

use App\Models\EmailCampaign;
use App\Services\AutomationRunner;
use App\Services\CampaignService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Time-based v5 automations + scheduled campaigns.
 * Coordinator scheduling (routes/console.php):
 *   Schedule::command('arman:growth-automations')->everyFifteenMinutes();
 */
class GrowthAutomationsCommand extends Command
{
    protected $signature = 'arman:growth-automations';
    protected $description = 'اجرای اتوماسیون‌های زمان‌محور (سبد رهاشده/رزرو نزدیک) و کمپین‌های زمان‌بندی‌شده';

    public function handle(): int
    {
        $counts = AutomationRunner::runDueScans();
        $this->info('سبد رهاشده: '.$counts['cart_abandoned'].' | رزرو نزدیک: '.$counts['booking_upcoming']);

        $queued = 0;
        EmailCampaign::withoutGlobalScopes()
            ->where('status', 'draft')
            ->whereNotNull('scheduled_at')->where('scheduled_at', '<=', now())
            ->chunkById(20, function ($campaigns) use (&$queued): void {
                foreach ($campaigns as $campaign) {
                    try {
                        CampaignService::queue($campaign);
                        $queued++;
                    } catch (Throwable $e) {
                        $this->warn('کمپین #'.$campaign->id.': '.$e->getMessage());
                    }
                }
            });
        $this->info('کمپین زمان‌بندی‌شده در صف: '.$queued);
        return self::SUCCESS;
    }
}
