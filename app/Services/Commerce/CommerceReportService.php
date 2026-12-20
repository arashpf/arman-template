<?php
namespace App\Services\Commerce;

use App\Models\Order;
use App\Models\Product;
use App\Models\SparePart;
use App\Models\VendorCommission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Profit / inventory / customer reports (v7). Paid orders only
 * (paid_at set); cost uses products.cost_price snapshot at report time
 * (items without a cost price count as zero cost and are reported in
 * items_without_cost so the number is never silently overstated).
 */
class CommerceReportService
{
    /** @return array<string,int> */
    public static function profit(?int $siteId = null, ?string $from = null, ?string $to = null): array
    {
        $orders = Order::withoutGlobalScopes()->whereNotNull('paid_at')
            ->when($siteId, fn ($q) => $q->where('site_id', $siteId))
            ->when($from, fn ($q) => $q->whereDate('paid_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('paid_at', '<=', $to));
        $orderIds = (clone $orders)->pluck('id');
        $revenue = (int) (clone $orders)->sum('total');
        $cost = 0;
        $itemsWithoutCost = 0;
        if ($orderIds->isNotEmpty() && Schema::hasColumn('products', 'cost_price')) {
            $row = DB::table('order_items')
                ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
                ->whereIn('order_items.order_id', $orderIds)
                ->selectRaw('COALESCE(SUM(COALESCE(products.cost_price,0) * order_items.quantity),0) as cost')
                ->selectRaw('SUM(CASE WHEN products.cost_price IS NULL THEN 1 ELSE 0 END) as missing')
                ->first();
            $cost = (int) ($row->cost ?? 0);
            $itemsWithoutCost = (int) ($row->missing ?? 0);
        }
        $commissions = Schema::hasTable('vendor_commissions')
            ? (int) VendorCommission::withoutGlobalScopes()
                ->whereIn('order_id', $orderIds)->where('status', '!=', 'reversed')
                ->sum('commission_amount')
            : 0;
        return [
            'orders' => $orderIds->count(),
            'revenue' => $revenue,
            'cost' => $cost,
            'vendor_commissions' => $commissions,
            'gross_profit' => $revenue - $cost - $commissions,
            'items_without_cost' => $itemsWithoutCost,
        ];
    }

    /** @return array<string,int> */
    public static function inventory(?int $siteId = null): array
    {
        $products = Product::withoutGlobalScopes()
            ->when($siteId, fn ($q) => $q->where('site_id', $siteId));
        $managed = (clone $products)->where('manage_stock', true);
        $value = Schema::hasColumn('products', 'cost_price')
            ? (int) (clone $managed)->selectRaw('COALESCE(SUM(COALESCE(cost_price,0) * COALESCE(stock,0)),0) as v')->value('v')
            : 0;
        $spareValue = 0;
        $spareLow = 0;
        if (Schema::hasTable('spare_parts')) {
            $parts = SparePart::withoutGlobalScopes()->where('is_active', true)
                ->when($siteId, fn ($q) => $q->where('site_id', $siteId));
            $spareValue = (int) (clone $parts)
                ->selectRaw('COALESCE(SUM(COALESCE(cost_price,0) * quantity),0) as v')->value('v');
            $spareLow = (clone $parts)->whereColumn('quantity', '<=', 'min_quantity')->count();
        }
        return [
            'products' => (clone $products)->count(),
            'managed_stock_products' => (clone $managed)->count(),
            'out_of_stock' => (clone $managed)->where('stock', '<=', 0)->count(),
            'stock_units' => (int) (clone $managed)->sum('stock'),
            'stock_cost_value' => $value,
            'spare_parts_cost_value' => $spareValue,
            'spare_parts_low_stock' => $spareLow,
        ];
    }

    /** @return array{customers:int,repeat_customers:int,top:array<int,array<string,mixed>>} */
    public static function customers(?int $siteId = null, int $limit = 10): array
    {
        $base = Order::withoutGlobalScopes()->whereNotNull('paid_at')->whereNotNull('user_id')
            ->when($siteId, fn ($q) => $q->where('site_id', $siteId));
        $rows = (clone $base)
            ->selectRaw('user_id, COUNT(*) as orders_count, COALESCE(SUM(total),0) as spent')
            ->groupBy('user_id')->orderByDesc('spent')->get();
        return [
            'customers' => $rows->count(),
            'repeat_customers' => $rows->where('orders_count', '>', 1)->count(),
            'top' => $rows->take(max(1, $limit))->map(fn ($r) => [
                'user_id' => (int) $r->user_id,
                'orders' => (int) $r->orders_count,
                'spent' => (int) $r->spent,
            ])->values()->all(),
        ];
    }
}
