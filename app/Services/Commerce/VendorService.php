<?php
namespace App\Services\Commerce;

use App\Models\Order;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorCommission;
use App\Models\VendorPayout;
use App\Models\VendorPayoutAllocation;
use App\Services\StatusTransitionService;
use App\Support\Modules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Light marketplace (v7): per-item commission ledger + settlements.
 *
 * Money rules: accrual runs once per order item (unique order_item_id),
 * only for paid orders and active vendors; payout creation/payment lock
 * the vendor + ledger rows inside a transaction so two settlements can
 * never spend the same accrued balance. Amounts are integer تومان.
 * Wired into OrderService: accrue on first full payment, reverse on
 * cancel/refund (both try/catch, idempotent, module-gated).
 * arman:vendor-accrue backfills anything missed.
 * V8 partial settlement: a commission row can be settled in parts
 * (amount or percent) via vendor_payout_allocations; settled_amount /
 * reversed_amount / clawback_amount track the row exactly, and a refund
 * after partial settlement turns the paid part into clawback debt
 * instead of silently losing it.
 */
class VendorService
{
    public static function enabled(): bool
    {
        return Modules::enabled('marketplace') && Schema::hasTable('vendor_commissions');
    }

    /** Accrue commissions for a paid order. Returns rows created. */
    public static function accrueForOrder(Order $order): int
    {
        if (!self::enabled() || !$order->isPaid()) return 0;
        return DB::transaction(function () use ($order): int {
            $created = 0;
            $items = $order->items()->with('product')->lockForUpdate()->get();
            foreach ($items as $item) {
                $vendorId = $item->vendor_id ?? $item->product?->vendor_id;
                if (!$vendorId) continue;
                if (VendorCommission::withoutGlobalScopes()->where('order_item_id', $item->id)->exists()) continue;
                $vendor = Vendor::withoutGlobalScopes()->lockForUpdate()->find($vendorId);
                if (!$vendor || !$vendor->isActive()) continue;
                // Vendor must belong to the order's site (null = primary).
                if ($vendor->site_id && $order->site_id && (int) $vendor->site_id !== (int) $order->site_id) continue;
                $gross = max(0, (int) $item->total);
                $percent = max(0.0, min(100.0, (float) $vendor->commission_percent));
                $commission = (int) round($gross * $percent / 100);
                VendorCommission::create([
                    'site_id' => $order->site_id,
                    'vendor_id' => $vendor->id,
                    'order_id' => $order->id,
                    'order_item_id' => $item->id,
                    'gross_amount' => $gross,
                    'commission_percent' => $percent,
                    'commission_amount' => $commission,
                    'vendor_amount' => $gross - $commission,
                    'status' => 'accrued',
                ]);
                if (Schema::hasColumn('order_items', 'vendor_id')) {
                    $item->forceFill([
                        'vendor_id' => $vendor->id,
                        'commission_amount' => $commission,
                        'vendor_amount' => $gross - $commission,
                    ])->saveQuietly();
                }
                $created++;
                try { \App\Services\Accounting\LedgerService::recordCommission(
                    VendorCommission::withoutGlobalScopes()->where('order_item_id', $item->id)->first()); } catch (\Throwable) {}
            }
            if ($created > 0) Modules::hook('vendor.commission_accrued', $order);
            return $created;
        });
    }

    /**
     * Reverse commission after cancel/refund (v8): the unsettled part is
     * reversed; any already-settled part becomes clawback_amount (vendor
     * debt, deducted from future settlements via availableBalance()).
     * Idempotent: fully reversed rows are skipped.
     */
    public static function reverseForOrder(Order $order): int
    {
        if (!Schema::hasTable('vendor_commissions')) return 0;
        return DB::transaction(function () use ($order): int {
            $rows = VendorCommission::withoutGlobalScopes()
                ->where('order_id', $order->id)
                ->whereIn('status', ['accrued', 'partially_settled', 'paid'])
                ->lockForUpdate()->get();
            $reversed = 0;
            foreach ($rows as $row) {
                $settled = (int) ($row->settled_amount ?? 0);
                if (!Schema::hasColumn('vendor_commissions', 'settled_amount')) {
                    // Pre-v8 schema: legacy whole-row reversal.
                    if ($row->status === 'accrued') { $row->update(['status' => 'reversed']); $reversed++; }
                    continue;
                }
                if ($row->status === 'paid' && $settled === 0) $settled = (int) $row->vendor_amount;
                $row->forceFill([
                    'settled_amount' => $settled,
                    'reversed_amount' => max(0, (int) $row->vendor_amount - $settled),
                    'clawback_amount' => $settled,
                    'status' => $settled > 0 ? 'partially_reversed' : 'reversed',
                ])->save();
                $reversed++;
            }
            return $reversed;
        });
    }

    /**
     * Balance available for a new payout (v8): outstanding (unsettled,
     * unreversed) commission minus clawback debt minus payouts already
     * requested/approved but not yet paid.
     */
    public static function availableBalance(Vendor $vendor): int
    {
        $query = VendorCommission::withoutGlobalScopes()->where('vendor_id', $vendor->id);
        if (Schema::hasColumn('vendor_commissions', 'settled_amount')) {
            $outstanding = (int) (clone $query)
                ->whereIn('status', ['accrued', 'partially_settled'])
                ->selectRaw('COALESCE(SUM(vendor_amount - settled_amount - reversed_amount),0) as total')
                ->value('total');
            $clawback = (int) (clone $query)->sum('clawback_amount');
        } else {
            $outstanding = (int) (clone $query)->where('status', 'accrued')->sum('vendor_amount');
            $clawback = 0;
        }
        $reserved = (int) VendorPayout::withoutGlobalScopes()
            ->where('vendor_id', $vendor->id)
            ->whereIn('status', ['requested', 'approved'])->sum('amount');
        return max(0, $outstanding - $clawback - $reserved);
    }

    /** Outstanding amount of one commission row (v8). */
    public static function outstanding(VendorCommission $row): int
    {
        return $row->outstandingAmount();
    }

    /**
     * Settle part of one commission row now (v8): creates a paid payout +
     * allocation for $amount (or $percent of the outstanding amount) and
     * updates the row. The rest stays accrued for a later settlement.
     */
    public static function partialSettle(
        VendorCommission $row, ?int $amount = null, ?float $percent = null,
        ?User $actor = null, ?string $reference = null,
    ): VendorPayout {
        if (!Schema::hasTable('vendor_payout_allocations')) {
            throw new RuntimeException('مایگریشن نسخه ۸ اجرا نشده است.');
        }
        return DB::transaction(function () use ($row, $amount, $percent, $actor, $reference): VendorPayout {
            $locked = VendorCommission::withoutGlobalScopes()->lockForUpdate()->findOrFail($row->id);
            if (!in_array($locked->status, ['accrued', 'partially_settled'], true)) {
                throw new RuntimeException('این ردیف کمیسیون قابل تسویه نیست.');
            }
            $outstanding = $locked->outstandingAmount();
            if ($percent !== null) {
                $percent = max(0.0, min(100.0, $percent));
                $amount = (int) round($outstanding * $percent / 100);
            }
            $amount = (int) $amount;
            if ($amount <= 0 || $amount > $outstanding) {
                throw new RuntimeException('مبلغ تسویه جزئی باید بین ۱ و مانده ردیف باشد.');
            }
            $payout = VendorPayout::create([
                'site_id' => $locked->site_id,
                'vendor_id' => $locked->vendor_id,
                'requested_by' => $actor?->id,
                'amount' => $amount,
                'status' => 'paid',
                'reference' => $reference,
                'note' => 'تسویه جزئی ردیف کمیسیون '.$locked->id,
                'paid_at' => now(),
            ]);
            VendorPayoutAllocation::create([
                'site_id' => $locked->site_id,
                'vendor_payout_id' => $payout->id,
                'vendor_commission_id' => $locked->id,
                'amount' => $amount,
            ]);
            $settled = (int) $locked->settled_amount + $amount;
            $locked->forceFill([
                'settled_amount' => $settled,
                'payout_id' => $locked->payout_id ?? $payout->id,
                'status' => $settled + (int) $locked->reversed_amount >= (int) $locked->vendor_amount
                    ? 'paid' : 'partially_settled',
            ])->save();
            try { \App\Services\Accounting\LedgerService::recordPayout($payout); } catch (\Throwable) {}
            Modules::hook('vendor.payout_paid', $payout);
            return $payout->refresh();
        });
    }

    /** Settlement report as CSV (v8): allocations + clawbacks, UTF-8 BOM. */
    public static function settlementCsv(?Vendor $vendor = null, ?string $from = null, ?string $to = null): string
    {
        $rows = [['payout_id','vendor_id','vendor_name','commission_id','order_id','amount','payout_status','reference','paid_at']];
        if (Schema::hasTable('vendor_payout_allocations')) {
            $allocations = VendorPayoutAllocation::withoutGlobalScopes()
                ->with(['payout.vendor', 'commission'])
                ->when($vendor, fn ($q) => $q->whereHas('payout', fn ($w) => $w->where('vendor_id', $vendor->id)))
                ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
                ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
                ->orderBy('id')->get();
            foreach ($allocations as $allocation) {
                $rows[] = [
                    $allocation->vendor_payout_id, $allocation->payout?->vendor_id,
                    $allocation->payout?->vendor?->name, $allocation->vendor_commission_id,
                    $allocation->commission?->order_id, (int) $allocation->amount,
                    $allocation->payout?->status, $allocation->payout?->reference,
                    optional($allocation->payout?->paid_at)->format('Y-m-d H:i:s'),
                ];
            }
        }
        $clawbacks = VendorCommission::withoutGlobalScopes()
            ->when($vendor, fn ($q) => $q->where('vendor_id', $vendor->id))
            ->when(Schema::hasColumn('vendor_commissions', 'clawback_amount'),
                fn ($q) => $q->where('clawback_amount', '>', 0))
            ->get();
        foreach ($clawbacks as $row) {
            if ((int) ($row->clawback_amount ?? 0) <= 0) continue;
            $rows[] = ['', $row->vendor_id, '', $row->id, $row->order_id,
                -(int) $row->clawback_amount, 'clawback', '', ''];
        }
        $out = "\xEF\xBB\xBF";
        foreach ($rows as $row) {
            $cells = array_map(function ($cell): string {
                $cell = (string) ($cell ?? '');
                // CSV formula-injection guard for spreadsheet apps.
                if ($cell !== '' && str_contains('=+-@', $cell[0]) && !is_numeric($cell)) $cell = "'".$cell;
                return '"'.str_replace('"', '""', $cell).'"';
            }, $row);
            $out .= implode(',', $cells)."\r\n";
        }
        return $out;
    }

    public static function requestPayout(Vendor $vendor, int $amount, ?User $actor = null, ?string $idempotencyKey = null): VendorPayout
    {
        if ($amount <= 0) throw new RuntimeException('مبلغ تسویه باید بیشتر از صفر باشد.');
        return DB::transaction(function () use ($vendor, $amount, $actor, $idempotencyKey): VendorPayout {
            if ($idempotencyKey) {
                $existing = VendorPayout::withoutGlobalScopes()
                    ->where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
                if ($existing) return $existing;
            }
            $locked = Vendor::withoutGlobalScopes()->lockForUpdate()->findOrFail($vendor->id);
            if ($amount > self::availableBalance($locked)) {
                throw new RuntimeException('مبلغ تسویه از موجودی قابل تسویه بیشتر است.');
            }
            $payout = VendorPayout::create([
                'site_id' => $locked->site_id,
                'vendor_id' => $locked->id,
                'requested_by' => $actor?->id,
                'amount' => $amount,
                'status' => 'requested',
                'idempotency_key' => $idempotencyKey,
            ]);
            Modules::hook('vendor.payout_requested', $payout);
            return $payout;
        });
    }

    /** Approve/reject/pay with the transition guard; paying settles ledger rows FIFO. */
    public static function transitionPayout(VendorPayout $payout, string $to, ?string $reference = null): VendorPayout
    {
        return DB::transaction(function () use ($payout, $to, $reference): VendorPayout {
            $locked = VendorPayout::withoutGlobalScopes()->lockForUpdate()->findOrFail($payout->id);
            StatusTransitionService::assertAllowed('vendor_payout', $locked->status, $to);
            if ($to === 'paid') {
                // V8: FIFO allocation, the last row may settle partially.
                $remaining = (int) $locked->amount;
                $rows = VendorCommission::withoutGlobalScopes()
                    ->where('vendor_id', $locked->vendor_id)
                    ->whereIn('status', ['accrued', 'partially_settled'])
                    ->orderBy('id')->lockForUpdate()->get();
                foreach ($rows as $row) {
                    if ($remaining <= 0) break;
                    $outstanding = Schema::hasColumn('vendor_commissions', 'settled_amount')
                        ? $row->outstandingAmount() : (int) $row->vendor_amount;
                    if ($outstanding <= 0) continue;
                    $take = min($outstanding, $remaining);
                    if (Schema::hasTable('vendor_payout_allocations')) {
                        VendorPayoutAllocation::firstOrCreate(
                            ['vendor_payout_id' => $locked->id, 'vendor_commission_id' => $row->id],
                            ['site_id' => $locked->site_id, 'amount' => $take]);
                    }
                    $settled = (int) ($row->settled_amount ?? 0) + $take;
                    $row->forceFill([
                        'settled_amount' => Schema::hasColumn('vendor_commissions', 'settled_amount')
                            ? $settled : ($row->settled_amount ?? 0),
                        'payout_id' => $row->payout_id ?? $locked->id,
                        'status' => $settled + (int) ($row->reversed_amount ?? 0) >= (int) $row->vendor_amount
                            ? 'paid' : 'partially_settled',
                    ])->save();
                    $remaining -= $take;
                }
                if ($remaining > 0) {
                    throw new RuntimeException('ردیف‌های کمیسیون برای پوشش کامل این تسویه کافی نیست؛ مبلغ را با موجودی هم‌تراز کنید.');
                }
                $locked->forceFill(['paid_at' => now(), 'reference' => $reference ?? $locked->reference]);
            }
            $locked->update(['status' => $to]);
            if ($to === 'paid') {
                try { \App\Services\Accounting\LedgerService::recordPayout($locked); } catch (\Throwable) {}
            }
            Modules::hook('vendor.payout_'.$to, $locked);
            return $locked->refresh();
        });
    }
}
