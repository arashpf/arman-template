<?php
namespace App\Services\Commerce;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Low-stock alerts (v5). A product/variant counts as low when stock is
 * managed and stock <= threshold (per-product low_stock_threshold when set,
 * otherwise the low_stock_threshold setting, default 5). Out-of-stock
 * (stock <= 0) is reported separately. All queries are guarded so the
 * panel works before the v5 migration.
 */
class LowStockService
{
    public static function defaultThreshold(): int
    {
        try {
            if (Schema::hasTable('settings')) {
                $value = Setting::get('low_stock_threshold');
                if ($value !== null && $value !== '') return max(0, (int) $value);
            }
        } catch (\Throwable) {
        }
        return 5;
    }

    public static function available(): bool
    {
        try {
            return Schema::hasTable('products')
                && Schema::hasColumn('products', 'manage_stock')
                && Schema::hasColumn('products', 'stock');
        } catch (\Throwable) {
            return false;
        }
    }

    public static function productQuery(): Builder
    {
        $threshold = self::defaultThreshold();
        $query = Product::query()->where('manage_stock', true)->whereNotNull('stock');
        if (self::hasThresholdColumn()) {
            $query->whereRaw('stock <= COALESCE(low_stock_threshold, ?)', [$threshold]);
        } else {
            $query->where('stock', '<=', $threshold);
        }
        return $query->orderBy('stock')->orderBy('title');
    }

    /** @return Collection<int,Product> */
    public static function lowStockProducts(int $limit = 20): Collection
    {
        if (!self::available()) return collect();
        try {
            return self::productQuery()->with('category')->limit(max(1, $limit))->get();
        } catch (\Throwable) {
            return collect();
        }
    }

    /** @return Collection<int,ProductVariant> variants at/under the default threshold */
    public static function lowStockVariants(int $limit = 20): Collection
    {
        try {
            if (!Schema::hasTable('product_variants')) return collect();
            return ProductVariant::query()->with('product')
                ->where('manage_stock', true)->where('is_active', true)
                ->whereNotNull('stock')->where('stock', '<=', self::defaultThreshold())
                ->orderBy('stock')->limit(max(1, $limit))->get();
        } catch (\Throwable) {
            return collect();
        }
    }

    /** @return array{low:int,out:int,variants_low:int,threshold:int} */
    public static function summary(): array
    {
        $summary = ['low' => 0, 'out' => 0, 'variants_low' => 0, 'threshold' => self::defaultThreshold()];
        if (!self::available()) return $summary;
        try {
            $summary['low'] = (int) self::productQuery()->count();
            $summary['out'] = (int) Product::query()
                ->where('manage_stock', true)->where('stock', '<=', 0)->count();
            if (Schema::hasTable('product_variants')) {
                $summary['variants_low'] = (int) ProductVariant::query()
                    ->where('manage_stock', true)->where('is_active', true)
                    ->whereNotNull('stock')->where('stock', '<=', $summary['threshold'])->count();
            }
        } catch (\Throwable) {
        }
        return $summary;
    }

    private static function hasThresholdColumn(): bool
    {
        try {
            return Schema::hasColumn('products', 'low_stock_threshold');
        } catch (\Throwable) {
            return false;
        }
    }
}
