<?php
namespace App\Jobs;

use App\Services\Commerce\LoyaltyService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Daily loyalty-points expiry (schedule: see v6 notes). Idempotent. */
class ExpireLoyaltyPoints implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $uniqueFor = 3600;

    public function uniqueId(): string { return 'loyalty-expiry'; }

    public function handle(): void
    {
        LoyaltyService::expireDue();
    }
}
