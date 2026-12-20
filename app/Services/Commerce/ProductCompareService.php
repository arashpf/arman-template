<?php
namespace App\Services\Commerce;
use App\Models\Product;
use App\Support\CurrentSite;
use Illuminate\Support\Collection;

/**
 * Session-based product comparison (v5). Stores up to MAX product ids per
 * site in the session (compare.{site}.ids), mirroring App\Support\Cart's
 * per-site session layout. No table needed; guests and customers alike.
 */
class ProductCompareService
{
    public const MAX = 4;

    private static function key(): string
    {
        return 'compare.'.(CurrentSite::id() ?? 'main').'.ids';
    }

    /** @return array<int,int> */
    public static function ids(): array
    {
        $ids = session(self::key(), []);
        return array_values(array_unique(array_filter(array_map('intval', (array) $ids))));
    }

    public static function count(): int
    {
        return count(self::ids());
    }

    public static function has(Product|int $product): bool
    {
        return in_array($product instanceof Product ? $product->id : $product, self::ids(), true);
    }

    /** @return array{added:bool,message:string,count:int} */
    public static function add(Product|int $product): array
    {
        $id = $product instanceof Product ? $product->id : $product;
        $ids = self::ids();
        if (in_array($id, $ids, true)) {
            return ['added' => false, 'message' => 'این محصول از قبل در فهرست مقایسه است.', 'count' => count($ids)];
        }
        if (count($ids) >= self::MAX) {
            return ['added' => false,
                'message' => 'حداکثر '.self::MAX.' محصول را می‌توانید مقایسه کنید؛ اول یکی را حذف کنید.',
                'count' => count($ids)];
        }
        $ids[] = $id;
        session([self::key() => $ids]);
        return ['added' => true, 'message' => 'به فهرست مقایسه اضافه شد.', 'count' => count($ids)];
    }

    public static function remove(Product|int $product): void
    {
        $id = $product instanceof Product ? $product->id : $product;
        session([self::key() => array_values(array_diff(self::ids(), [$id]))]);
    }

    /** @return array{added:bool,message:string,count:int} */
    public static function toggle(Product|int $product): array
    {
        if (self::has($product)) {
            self::remove($product);
            return ['added' => false, 'message' => 'از فهرست مقایسه حذف شد.', 'count' => self::count()];
        }
        return self::add($product);
    }

    public static function clear(): void
    {
        session()->forget(self::key());
    }

    /** Published products in comparison order, with cover/category loaded. */
    public static function products(): Collection
    {
        $ids = self::ids();
        if ($ids === []) return collect();
        $products = Product::published()->with(['cover', 'category'])
            ->whereIn('id', $ids)->get()->keyBy('id');
        // Drop ids that no longer resolve (unpublished/deleted/other site).
        $valid = array_values(array_filter($ids, fn (int $id) => $products->has($id)));
        if ($valid !== $ids) session([self::key() => $valid]);
        return collect($valid)->map(fn (int $id) => $products[$id]);
    }

    /**
     * Comparison table rows: union of spec keys across compared products.
     * @return array<int,array{key:string,values:array<int,?string>}>
     */
    public static function specRows(?Collection $products = null): array
    {
        $products = $products ?? self::products();
        // Specs are stored by the panel repeater as [{label, value}, ...];
        // older data may be a plain label => value map. Support both
        // (v6 audit fix: the map-only reader showed an empty table).
        $normalize = function ($specs): array {
            $out = [];
            foreach ((array) $specs as $key => $value) {
                if (is_array($value) && isset($value['label'])) {
                    $out[(string) $value['label']] = isset($value['value']) ? (string) $value['value'] : null;
                } elseif (is_scalar($value)) {
                    $out[(string) $key] = (string) $value;
                }
            }
            return $out;
        };
        $keys = [];
        $perProduct = [];
        foreach ($products as $product) {
            $map = $normalize($product->specs ?? []);
            $perProduct[] = $map;
            foreach (array_keys($map) as $key) $keys[$key] = true;
        }
        $rows = [];
        foreach (array_keys($keys) as $key) {
            $values = [];
            foreach ($perProduct as $map) $values[] = $map[$key] ?? null;
            $rows[] = ['key' => $key, 'values' => $values];
        }
        return $rows;
    }
}
