<?php
namespace App\Services\Industries;

use App\Models\PurchaseRequest;
use App\Models\SparePart;
use App\Models\User;
use App\Services\StatusTransitionService;
use App\Support\Modules;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Industrial ops (v7): locked stock adjustments + purchase flow. */
class IndustrialService
{
    /** Adjust spare-part stock under lock; never below zero. */
    public static function adjustStock(SparePart $part, int $delta, ?string $reason = null): SparePart
    {
        return DB::transaction(function () use ($part, $delta, $reason): SparePart {
            $locked = SparePart::withoutGlobalScopes()->lockForUpdate()->findOrFail($part->id);
            $next = (int) $locked->quantity + $delta;
            if ($next < 0) throw new RuntimeException('موجودی قطعه کافی نیست.');
            $locked->update(['quantity' => $next]);
            Modules::hook('industrial.stock_adjusted', $locked);
            if ($locked->isLowStock()) Modules::hook('industrial.low_stock', $locked);
            return $locked->refresh();
        });
    }

    public static function transitionPurchase(PurchaseRequest $request, string $to, ?User $actor = null): PurchaseRequest
    {
        StatusTransitionService::assertAllowed('purchase_request', $request->status, $to);
        $extra = $to === 'approved'
            ? ['approved_by' => $actor?->id, 'approved_at' => now()] : [];
        $request->update(array_merge(['status' => $to], $extra));
        Modules::hook('industrial.purchase_'.$to, $request);
        return $request->refresh();
    }

    /** Estimated total from items: [{title,quantity,unit_price},...] */
    public static function estimateTotal(array $items): int
    {
        $total = 0;
        foreach ($items as $item) {
            if (!is_array($item)) continue;
            $total += max(0, (int) ($item['quantity'] ?? 0)) * max(0, (int) ($item['unit_price'] ?? 0));
        }
        return $total;
    }
}
