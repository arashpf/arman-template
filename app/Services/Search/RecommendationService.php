<?php

namespace App\Services\Search;

use App\Http\Middleware\TrackPageView;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\PageView;
use App\Models\Product;
use App\Models\User;
use App\Support\CurrentSite;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Product recommendations for the search/front layer (v8).
 *
 * Signals, strongest first: explicit category, the categories of the
 * signed-in user's paid purchases, the categories of products this
 * visitor viewed today (privacy-first daily hash, same as page-view
 * tracking — no raw IP/UA is stored or returned), then best sellers /
 * featured fallback. Results are cached briefly per site+signal and
 * contain only public product fields — never order or user data.
 */
class RecommendationService
{
    private const CACHE_TTL = 300;

    /** @return array<int, array{title:string,url:string,price:?int,category:?string,reason:string}> */
    public static function forRequest(Request $request, int $limit = 8): array
    {
        $limit = max(1, min(24, $limit));
        $categorySlug = trim((string) $request->query('category', ''));
        $user = $request->user();

        // Cache key carries only a signal fingerprint, never raw identity
        // beyond the user id needed to separate personalised lists.
        $fingerprint = $categorySlug !== ''
            ? 'cat:'.$categorySlug
            : ($user ? 'user:'.$user->id : 'guest:'.substr(TrackPageView::visitorHash($request), 0, 16));
        $cacheKey = 'arman.recommendations.'.(CurrentSite::id() ?? 'main').'.'.$fingerprint.'.'.$limit;

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($request, $limit, $categorySlug, $user): array {
            [$products, $reason] = self::pick($request, $limit, $categorySlug, $user);

            return $products->map(fn (Product $p) => [
                'title' => (string) $p->title,
                'url' => Route::has('products.show') ? route('products.show', $p->slug) : url('/products/'.$p->slug),
                'price' => $p->price !== null ? (int) $p->price : null,
                'category' => $p->category?->name,
                'reason' => $reason,
            ])->all();
        });
    }

    /** @return array{0: Collection, 1: string} */
    private static function pick(Request $request, int $limit, string $categorySlug, ?User $user): array
    {
        if ($categorySlug !== '') {
            $category = Category::activeFor('product')->where('slug', $categorySlug)->first();
            if ($category) {
                $items = Product::published()->with('category')
                    ->where('category_id', $category->id)->limit($limit)->get();
                if ($items->isNotEmpty()) {
                    return [$items, 'category'];
                }
            }
        }

        $exclude = [];
        $categoryIds = [];
        $reason = 'popular';

        if ($user && Schema::hasTable('order_items')) {
            $bought = OrderItem::query()
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.user_id', $user->id)
                ->whereNotNull('orders.paid_at')
                ->whereNotNull('order_items.product_id')
                ->pluck('order_items.product_id')->unique()->all();
            if ($bought !== []) {
                $exclude = $bought;
                $categoryIds = Product::withoutGlobalScopes()->whereIn('id', $bought)
                    ->whereNotNull('category_id')->pluck('category_id')->unique()->all();
                $reason = 'purchases';
            }
        }

        if ($categoryIds === [] && Schema::hasTable('page_views')) {
            // Products viewed today by this anonymous visitor hash.
            $paths = PageView::query()
                ->where('visitor_hash', TrackPageView::visitorHash($request))
                ->where('path', 'like', '/products/%')
                ->where('viewed_at', '>=', now()->startOfDay())
                ->orderByDesc('viewed_at')->limit(20)->pluck('path');
            $slugs = $paths->map(fn ($p) => trim(str_replace('/products/', '', (string) $p), '/'))
                ->filter(fn ($s) => $s !== '' && !str_contains($s, '/'))->unique()->all();
            if ($slugs !== []) {
                $viewed = Product::published()->whereIn('slug', $slugs)->get();
                $exclude = array_merge($exclude, $viewed->pluck('id')->all());
                $categoryIds = $viewed->pluck('category_id')->filter()->unique()->all();
                $reason = 'views';
            }
        }

        if ($categoryIds !== []) {
            $items = Product::published()->with('category')
                ->whereIn('category_id', $categoryIds)
                ->when($exclude !== [], fn ($q) => $q->whereNotIn('id', $exclude))
                ->limit($limit)->get();
            if ($items->isNotEmpty()) {
                return [self::fill($items, $limit, $exclude), $reason];
            }
        }

        return [self::bestSellers($limit, $exclude), 'popular'];
    }

    private static function fill(Collection $items, int $limit, array $exclude): Collection
    {
        if ($items->count() >= $limit) {
            return $items->take($limit)->values();
        }
        $more = self::bestSellers($limit, array_merge($exclude, $items->pluck('id')->all()));

        return $items->concat($more)->take($limit)->values();
    }

    private static function bestSellers(int $limit, array $exclude = []): Collection
    {
        $base = Product::published()->with('category')
            ->when($exclude !== [], fn ($q) => $q->whereNotIn('id', $exclude));
        if (!Schema::hasTable('order_items')) {
            return $base->limit($limit)->get();
        }
        $ids = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotNull('orders.paid_at')->whereNotNull('order_items.product_id')
            ->selectRaw('order_items.product_id, SUM(order_items.quantity) as qty')
            ->groupBy('order_items.product_id')->orderByDesc('qty')
            ->limit($limit * 3)->pluck('product_id')
            ->reject(fn ($id) => in_array($id, $exclude, true))->all();
        $items = $ids === [] ? collect()
            : (clone $base)->whereIn('id', $ids)->get()
                ->sortBy(fn (Product $p) => array_search($p->id, $ids, true))->values();
        if ($items->count() < $limit) {
            $items = $items->concat(
                (clone $base)->whereNotIn('id', $items->pluck('id')->all())
                    ->limit($limit - $items->count())->get()
            )->values();
        }

        return $items->take($limit)->values();
    }
}
