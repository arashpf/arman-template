<?php
namespace App\Console\Commands;
use App\Support\AdminNotifier;
use Illuminate\Console\Command;
/**
 * Scan for new orders/leads/bookings and create panel notifications.
 * Idempotent (dedupe key per item+user), so it is safe every minute.
 * Schedule (coordinator, routes/console.php):
 *   Schedule::command('arman:notify-admins')->everyMinute()->withoutOverlapping();
 */
class NotifyAdminsCommand extends Command
{
    protected $signature = 'arman:notify-admins {--hours= : بازه اسکن به ساعت}';
    protected $description = 'ساخت اعلان پنل برای سفارش/لید/رزرو جدید';

    public function handle(): int
    {
        $hours = $this->option('hours') ? max(1, (int) $this->option('hours')) : null;
        $created = AdminNotifier::scanRecent($hours);
        $this->info("{$created} اعلان جدید ساخته شد.");
        return self::SUCCESS;
    }
}
