<?php
namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Faceted product discovery (v6): category, price range, stock, technical
 * spec (label=value from the specs repeater), free text, and sorting by
 * price / newest / best-selling. All filters live in the query string so
 * URLs are shareable and pagination preserves them.
 */
class ProductSearchService
{
    public const SORTS = [
        'default' => 'پیش‌فرض', 'newest' => 'جدیدترین',
        'price_asc' => 'ارزان‌ترین', 'price_desc' => 'گران‌ترین',
        'best_selling' => 'پرفروش‌ترین',
    ];

    /** Normalize raw request input into a safe filter set. */
    public static function filters(array $input): array
    {
        $sort = (string) ($input['sort'] ?? 'default');
        return [
            'q' => trim((string) ($input['q'] ?? '')),
            'category' => trim((string) ($input['category'] ?? '')),
            'min_price' => isset($input['min_price']) && $input['min_price'] !== '' ? max(0, (int) $input['min_price']) : null,
            'max_price' => isset($input['max_price']) && $input['max_price'] !== '' ? max(0, (int) $input['max_price']) : null,
            'in_stock' => filter_var($input['in_stock'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'spec_label' => trim((string) ($input['spec_label'] ?? '')),
            'spec_value' => trim((string) ($input['spec_value'] ?? '')),
            'sort' => array_key_exists($sort, self::SORTS) ? $sort : 'default',
        ];
    }

    public static function query(array $filters): Builder
    {
        $query = Product::published()->with(['cover', 'category']);
        // published() adds default ordering; explicit sorts replace it.
        if ($filters['sort'] !== 'default') $query->reorder();

        if ($filters['q'] !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $filters['q']).'%';
            $query->where(fn ($w) => $w->where('title', 'like', $like)
                ->orWhere('excerpt', 'like', $like)->orWhere('sku', 'like', $like));
        }
        if ($filters['category'] !== '') {
            $category = Category::activeFor('product')->where('slug', $filters['category'])->first();
            $query->where('category_id', $category?->id ?? -1);
        }
        // Effective price: sale price when set and lower, else base price.
        $priceExpr = 'CASE WHEN sale_price IS NOT NULL AND price IS NOT NULL AND sale_price < price THEN sale_price ELSE price END';
        if ($filters['min_price'] !== null) $query->whereRaw("($priceExpr) >= ?", [$filters['min_price']]);
        if ($filters['max_price'] !== null) $query->whereRaw("($priceExpr) <= ?", [$filters['max_price']]);
        if ($filters['in_stock']) {
            $query->where(fn ($w) => $w->where('manage_stock', false)
                ->orWhereNull('manage_stock')->orWhere('stock', '>', 0));
        }
        if ($filters['spec_label'] !== '' && $filters['spec_value'] !== '') {
            self::applySpecFilter($query, $filters['spec_label'], $filters['spec_value']);
        }

        match ($filters['sort']) {
            'newest' => $query->orderByDesc('created_at')->orderByDesc('id'),
            'price_asc' => $query->orderByRaw("($priceExpr) IS NULL, ($priceExpr) ASC"),
            'price_desc' => $query->orderByRaw("($priceExpr) IS NULL, ($priceExpr) DESC"),
            'best_selling' => $query->orderByDesc(
                DB::table('order_items')
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->whereColumn('order_items.product_id', 'products.id')
                    ->whereNotIn('orders.status', ['cancelled', 'refunded'])
                    ->whereNotNull('orders.paid_at')
                    ->selectRaw('COALESCE(SUM(order_items.quantity),0)')
            )->orderByDesc('products.id'),
            default => null,
        };
        return $query;
    }

    public static function paginate(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        return self::query($filters)->paginate($perPage)->withQueryString();
    }

    /** Spec filter over the [{label,value}] JSON repeater, per DB driver. */
    private static function applySpecFilter(Builder $query, string $label, string $value): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            $query->whereRaw(
                "EXISTS (SELECT 1 FROM json_each(products.specs) WHERE json_extract(value,'$.label') = ? AND json_extract(value,'$.value') = ?)",
                [$label, $value]
            );
        } elseif ($driver === 'mysql') {
            $query->whereRaw(
                "JSON_SEARCH(specs, 'one', ?, NULL, '$[*].value') IS NOT NULL AND JSON_SEARCH(specs, 'one', ?, NULL, '$[*].label') IS NOT NULL",
                [$value, $label]
            );
        } elseif ($driver === 'pgsql') {
            $query->whereRaw('specs::jsonb @> ?::jsonb', [json_encode([['label' => $label, 'value' => $value]])]);
        } else {
            $query->where('specs', 'like', '%'.$value.'%');
        }
    }

    /**
     * Facet values for the filter form: categories with counts, price
     * bounds and spec label => values (scanned from published products,
     * capped so a huge catalog stays cheap).
     */
    public static function facets(): array
    {
        $categories = Category::activeFor('product')
            ->withCount(['products' => fn ($q) => $q->where('is_published', true)])->get();
        $bounds = Product::published()->reorder()
            ->selectRaw('MIN(price) as min_price, MAX(price) as max_price')->first();
        $specs = [];
        Product::published()->reorder()->whereNotNull('specs')->limit(1000)
            ->pluck('specs')->each(function ($rows) use (&$specs): void {
                foreach ((array) $rows as $row) {
                    if (is_array($row) && !empty($row['label']) && isset($row['value'])) {
                        $specs[(string) $row['label']][(string) $row['value']] = true;
                    }
                }
            });
        foreach ($specs as $label => $values) $specs[$label] = array_keys($values);
        return [
            'categories' => $categories,
            'min_price' => $bounds?->min_price !== null ? (int) $bounds->min_price : null,
            'max_price' => $bounds?->max_price !== null ? (int) $bounds->max_price : null,
            'specs' => $specs,
            'sorts' => self::SORTS,
        ];
    }
}
