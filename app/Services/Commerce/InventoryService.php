<?php
namespace App\Services\Commerce;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Warehousing (v8): cost/valuation, real profit, reorder alerts and
 * inter-warehouse transfers.
 *
 * Warehouse stock rows (warehouse_stocks) are the per-warehouse truth;
 * products.stock stays the storefront total managed by OrderService.
 * Transfers lock both rows in a fixed order inside one transaction and
 * write a signed movement pair, so concurrent transfers cannot oversell
 * or deadlock. Receiving stock updates the weighted-average cost.
 */
class InventoryService
{
    public static function available(): bool
    {
        return Schema::hasTable('warehouse_stocks') && Schema::hasTable('stock_movements');
    }

    /** Unit cost for a product/variant: variant cost, average, then cost_price. */
    public static function unitCost(Product $product, ?ProductVariant $variant = null): ?int
    {
        $cost = $variant?->cost_price ?? $product->average_cost ?? $product->cost_price;
        return $cost === null ? null : (int) $cost;
    }

    /**
     * Inventory valuation: warehouse rows when present, otherwise the
     * storefront stock × unit cost. Products without a cost are counted
     * separately instead of being valued at zero silently.
     * @return array{value:int,units:int,products:int,without_cost:int,by_warehouse:array<int,array{warehouse_id:int,name:string,value:int,units:int}>}
     */
    public static function valuation(?int $siteId = null): array
    {
        $result = ['value' => 0, 'units' => 0, 'products' => 0, 'without_cost' => 0, 'by_warehouse' => []];
        if (self::available() && WarehouseStock::withoutGlobalScopes()->exists()) {
            $rows = WarehouseStock::withoutGlobalScopes()->with(['product', 'warehouse'])
                ->when($siteId !== null, fn ($q) => $q->where(fn ($w) => $w
                    ->where('site_id', $siteId)->orWhereNull('site_id')))
                ->get();
            $seen = [];
            foreach ($rows as $row) {
                $cost = $row->average_cost ?? $row->product?->average_cost ?? $row->product?->cost_price;
                if ($cost === null) { $result['without_cost']++; continue; }
                $value = max(0, (int) $row->quantity) * (int) $cost;
                $result['value'] += $value;
                $result['units'] += max(0, (int) $row->quantity);
                $seen[$row->product_id] = true;
                $warehouseId = (int) $row->warehouse_id;
                $result['by_warehouse'][$warehouseId] ??= [
                    'warehouse_id' => $warehouseId,
                    'name' => $row->warehouse?->name ?? ('انبار '.$warehouseId),
                    'value' => 0, 'units' => 0];
                $result['by_warehouse'][$warehouseId]['value'] += $value;
                $result['by_warehouse'][$warehouseId]['units'] += max(0, (int) $row->quantity);
            }
            $result['products'] = count($seen);
            $result['by_warehouse'] = array_values($result['by_warehouse']);
            return $result;
        }
        $products = Product::withoutGlobalScopes()
            ->when($siteId !== null, fn ($q) => $q->where(fn ($w) => $w
                ->where('site_id', $siteId)->orWhereNull('site_id')))
            ->where('manage_stock', true)->get();
        foreach ($products as $product) {
            $cost = self::unitCost($product);
            if ($cost === null) { $result['without_cost']++; continue; }
            $result['value'] += max(0, (int) $product->stock) * $cost;
            $result['units'] += max(0, (int) $product->stock);
            $result['products']++;
        }
        return $result;
    }

    /**
     * Real profit of an order from the frozen unit-cost snapshot (v8);
     * legacy lines fall back to the product's current cost and are flagged.
     * @return array{revenue:int,cost:int,profit:int,margin_percent:?float,estimated_lines:int}
     */
    public static function profitForOrder(Order $order): array
    {
        $order->loadMissing('items.product');
        $revenue = 0;
        $cost = 0;
        $estimated = 0;
        foreach ($order->items as $item) {
            $revenue += (int) $item->total;
            $unitCost = $item->unit_cost ?? ($item->product ? self::unitCost($item->product) : null);
            if ($item->unit_cost === null) $estimated++;
            $cost += (int) ($unitCost ?? 0) * (int) $item->quantity;
        }
        $profit = $revenue - $cost;
        return ['revenue' => $revenue, 'cost' => $cost, 'profit' => $profit,
            'margin_percent' => $revenue > 0 ? round($profit / $revenue * 100, 1) : null,
            'estimated_lines' => $estimated];
    }

    /** Aggregate real profit over paid orders in a window. */
    public static function profitReport(int $days = 30, ?int $siteId = null): array
    {
        $orders = Order::withoutGlobalScopes()->with('items.product')
            ->where('created_at', '>=', now()->subDays(max(1, $days) - 1)->startOfDay())
            ->where(fn ($q) => $q->whereNotNull('paid_at')->orWhere('paid_amount', '>', 0))
            ->when($siteId !== null, fn ($q) => $q->where('site_id', $siteId))
            ->get();
        $total = ['orders' => $orders->count(), 'revenue' => 0, 'cost' => 0, 'profit' => 0];
        foreach ($orders as $order) {
            $profit = self::profitForOrder($order);
            $total['revenue'] += $profit['revenue'];
            $total['cost'] += $profit['cost'];
            $total['profit'] += $profit['profit'];
        }
        $total['margin_percent'] = $total['revenue'] > 0
            ? round($total['profit'] / $total['revenue'] * 100, 1) : null;
        return $total;
    }

    /**
     * Reorder alerts: managed stock at/under the reorder point
     * (product reorder_point, else low_stock_threshold, else default).
     * @return Collection<int,array{product:Product,stock:int,reorder_point:int,suggested:int}>
     */
    public static function reorderAlerts(int $limit = 50): Collection
    {
        $default = LowStockService::defaultThreshold();
        return Product::query()->where('manage_stock', true)->whereNotNull('stock')
            ->orderBy('stock')->limit(500)->get()
            ->map(function (Product $product) use ($default): ?array {
                $point = $product->reorder_point ?? $product->low_stock_threshold ?? $default;
                if ((int) $product->stock > (int) $point) return null;
                return ['product' => $product, 'stock' => (int) $product->stock,
                    'reorder_point' => (int) $point,
                    // Suggest refilling to twice the reorder point.
                    'suggested' => max(1, (int) $point * 2 - (int) $product->stock)];
            })
            ->filter()->take(max(1, $limit))->values();
    }

    /** Receive purchased stock into a warehouse; updates weighted-average cost. */
    public static function receive(
        Warehouse $warehouse, Product $product, int $quantity, int $unitCost,
        ?ProductVariant $variant = null, ?User $actor = null, ?string $reference = null,
    ): WarehouseStock {
        self::assertAvailable();
        if ($quantity <= 0 || $unitCost < 0) throw new RuntimeException('تعداد و بهای ورود باید مثبت باشد.');
        return DB::transaction(function () use ($warehouse, $product, $quantity, $unitCost, $variant, $actor, $reference): WarehouseStock {
            $row = self::lockedRow($warehouse, $product, $variant, create: true);
            $oldQty = max(0, (int) $row->quantity);
            $oldCost = (int) ($row->average_cost ?? $unitCost);
            $newQty = $oldQty + $quantity;
            $average = $newQty > 0
                ? (int) round(($oldQty * $oldCost + $quantity * $unitCost) / $newQty)
                : $unitCost;
            $row->forceFill(['quantity' => $newQty, 'average_cost' => $average])->save();
            // Keep the product-level average cost in step for profit reports.
            if (Schema::hasColumn('products', 'average_cost')) {
                Product::withoutGlobalScopes()->whereKey($product->id)
                    ->update(['average_cost' => $average]);
            }
            self::movement($warehouse, $product, $variant, 'receipt', $quantity, $unitCost,
                $reference, $actor, 'ورود خرید به انبار '.$warehouse->name);
            return $row->refresh();
        });
    }

    /**
     * Transfer stock between warehouses atomically. Both rows are locked
     * in warehouse-id order; insufficient source stock aborts everything.
     * @return array{from:WarehouseStock,to:WarehouseStock,reference:string}
     */
    public static function transfer(
        Warehouse $from, Warehouse $to, Product $product, int $quantity,
        ?ProductVariant $variant = null, ?User $actor = null, ?string $note = null,
    ): array {
        self::assertAvailable();
        if ($from->id === $to->id) throw new RuntimeException('انبار مبدأ و مقصد یکی است.');
        if ($quantity <= 0) throw new RuntimeException('تعداد انتقال باید مثبت باشد.');
        if ($from->site_id && $to->site_id && (int) $from->site_id !== (int) $to->site_id) {
            throw new RuntimeException('انتقال بین انبارهای دو سایت مختلف مجاز نیست.');
        }
        $reference = 'transfer:'.Str::uuid();
        return DB::transaction(function () use ($from, $to, $product, $quantity, $variant, $actor, $note, $reference): array {
            // Fixed lock order (lower warehouse id first) prevents deadlocks.
            $ordered = collect([$from, $to])->sortBy('id')->values();
            $rows = [];
            foreach ($ordered as $warehouse) {
                $rows[$warehouse->id] = self::lockedRow($warehouse, $product, $variant, create: true);
            }
            $source = $rows[$from->id];
            $destination = $rows[$to->id];
            if ((int) $source->quantity < $quantity) {
                throw new RuntimeException('موجودی انبار مبدأ کافی نیست.');
            }
            $unitCost = $source->average_cost ?? self::unitCost($product, $variant);
            $source->forceFill(['quantity' => (int) $source->quantity - $quantity])->save();
            $destQty = max(0, (int) $destination->quantity);
            $destCost = (int) ($destination->average_cost ?? $unitCost ?? 0);
            $destination->forceFill([
                'quantity' => $destQty + $quantity,
                'average_cost' => $unitCost === null ? $destination->average_cost
                    : (int) round(($destQty * $destCost + $quantity * (int) $unitCost) / max(1, $destQty + $quantity)),
            ])->save();
            self::movement($from, $product, $variant, 'transfer_out', -$quantity, $unitCost,
                $reference, $actor, $note ?: 'انتقال به '.$to->name);
            self::movement($to, $product, $variant, 'transfer_in', $quantity, $unitCost,
                $reference, $actor, $note ?: 'انتقال از '.$from->name);
            return ['from' => $source->refresh(), 'to' => $destination->refresh(), 'reference' => $reference];
        });
    }

    /** Manual stock adjustment (signed) with a movement record. */
    public static function adjust(
        Warehouse $warehouse, Product $product, int $delta,
        ?ProductVariant $variant = null, ?User $actor = null, ?string $note = null,
    ): WarehouseStock {
        self::assertAvailable();
        if ($delta === 0) throw new RuntimeException('مقدار اصلاح صفر است.');
        return DB::transaction(function () use ($warehouse, $product, $delta, $variant, $actor, $note): WarehouseStock {
            $row = self::lockedRow($warehouse, $product, $variant, create: true);
            $newQty = (int) $row->quantity + $delta;
            if ($newQty < 0) throw new RuntimeException('موجودی نمی‌تواند منفی شود.');
            $row->forceFill(['quantity' => $newQty])->save();
            self::movement($warehouse, $product, $variant, 'adjust', $delta,
                $row->average_cost ?? self::unitCost($product, $variant), null, $actor, $note);
            return $row->refresh();
        });
    }

    private static function lockedRow(Warehouse $warehouse, Product $product, ?ProductVariant $variant, bool $create): WarehouseStock
    {
        $variantId = $variant?->id ?? 0;
        $row = WarehouseStock::withoutGlobalScopes()
            ->where('warehouse_id', $warehouse->id)
            ->where('product_id', $product->id)
            ->where('variant_id', $variantId)
            ->lockForUpdate()->first();
        if (!$row && $create) {
            $row = WarehouseStock::create([
                'site_id' => $warehouse->site_id ?? $product->site_id,
                'warehouse_id' => $warehouse->id,
                'product_id' => $product->id,
                'variant_id' => $variantId,
                'quantity' => 0,
                'reorder_point' => $variant?->reorder_point ?? $product->reorder_point,
                'average_cost' => self::unitCost($product, $variant),
            ]);
            $row = WarehouseStock::withoutGlobalScopes()->lockForUpdate()->findOrFail($row->id);
        }
        return $row;
    }

    private static function movement(
        Warehouse $warehouse, Product $product, ?ProductVariant $variant,
        string $type, int $quantity, ?int $unitCost, ?string $reference,
        ?User $actor, ?string $note,
    ): void {
        StockMovement::create([
            'site_id' => $warehouse->site_id ?? $product->site_id,
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'variant_id' => $variant?->id ?? 0,
            'type' => $type, 'quantity' => $quantity, 'unit_cost' => $unitCost,
            'reference' => $reference, 'created_by' => $actor?->id,
            'note' => $note ? mb_substr($note, 0, 500) : null,
        ]);
    }

    private static function assertAvailable(): void
    {
        if (!self::available()) throw new RuntimeException('مایگریشن نسخه ۸ اجرا نشده است.');
    }
}
