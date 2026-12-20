<?php
namespace App\Services\Commerce;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Simple recommendations (v7): published products from the categories the
 * user actually bought (paid orders), excluding already-bought items;
 * guests / new users get featured-by-sales fallback (best sellers).
 * Site scoping comes from Product's BelongsToSite global scope.
 */
class RecommendationService
{
    public static function forUser(?User $user, int $limit = 8): Collection
    {
        $limit = max(1, min(50, $limit));
        if ($user && Schema::hasTable('order_items')) {
            $bought = OrderItem::query()
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.user_id', $user->id)
                ->whereNotNull('orders.paid_at')
                ->whereNotNull('order_items.product_id')
                ->pluck('order_items.product_id')->unique()->all();
            if ($bought !== []) {
                $categoryIds = Product::withoutGlobalScopes()
                    ->whereIn('id', $bought)->whereNotNull('category_id')
                    ->pluck('category_id')->unique()->all();
                if ($categoryIds !== []) {
                    $items = Product::published()
                        ->whereIn('category_id', $categoryIds)
                        ->whereNotIn('id', $bought)->limit($limit)->get();
                    if ($items->isNotEmpty()) return $items;
                }
            }
        }
        return self::bestSellers($limit);
    }

    public static function relatedTo(Product $product, int $limit = 8): Collection
    {
        $limit = max(1, min(50, $limit));
        $related = $product->relatedProducts($limit);
        if ($related->count() >= $limit) return $related;
        $fill = Product::published()
            ->whereKeyNot($product->id)
            ->when($product->category_id, fn ($q) => $q->where('category_id', $product->category_id))
            ->whereNotIn('id', $related->pluck('id')->all())
            ->limit($limit - $related->count())->get();
        return $related->concat($fill)->values();
    }

    public static function bestSellers(int $limit = 8): Collection
    {
        if (!Schema::hasTable('order_items')) {
            return Product::published()->limit($limit)->get();
        }
        $ids = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotNull('orders.paid_at')->whereNotNull('order_items.product_id')
            ->selectRaw('order_items.product_id, SUM(order_items.quantity) as qty')
            ->groupBy('order_items.product_id')->orderByDesc('qty')
            ->limit($limit * 2)->pluck('product_id')->all();
        $items = $ids === [] ? new Collection()
            : Product::published()->whereIn('id', $ids)->get()
                ->sortBy(fn (Product $p) => array_search($p->id, $ids, true))->values();
        if ($items->count() < $limit) {
            $items = $items->concat(Product::published()
                ->whereNotIn('id', $items->pluck('id')->all())
                ->limit($limit - $items->count())->get())->values();
        }
        return $items->take($limit)->values();
    }
}
