<?php
namespace App\Console\Commands;

use App\Models\Order;
use App\Services\Commerce\VendorService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/**
 * php artisan arman:vendor-accrue [--days=30]
 * Backfill/safety net: accrue commissions for recently paid orders that
 * have vendor items but no ledger row yet (accrual itself is idempotent).
 */
class VendorAccrueCommand extends Command
{
    protected $signature = 'arman:vendor-accrue {--days=30 : Look back this many days}';
    protected $description = 'Accrue marketplace vendor commissions for paid orders (idempotent)';

    public function handle(): int
    {
        if (!VendorService::enabled()) {
            $this->info('ماژول چندفروشندگی خاموش است؛ کاری انجام نشد.');
            return self::SUCCESS;
        }
        $created = 0;
        Order::withoutGlobalScopes()->whereNotNull('paid_at')
            ->where('paid_at', '>=', now()->subDays(max(1, (int) $this->option('days'))))
            ->when(Schema::hasColumn('order_items', 'vendor_id'), fn ($q) => $q->whereHas(
                'items', fn ($i) => $i->whereNotNull('vendor_id')
                    ->orWhereHas('product', fn ($p) => $p->whereNotNull('vendor_id'))))
            ->orderBy('id')->chunkById(100, function ($orders) use (&$created): void {
                foreach ($orders as $order) $created += VendorService::accrueForOrder($order);
            });
        $this->info("ردیف کمیسیون جدید: {$created}.");
        return self::SUCCESS;
    }
}
