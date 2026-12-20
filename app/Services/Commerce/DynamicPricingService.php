<?php
namespace App\Services\Commerce;

use App\Models\DynamicPriceRule;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Modules;
use Illuminate\Support\Facades\Schema;

/**
 * Dynamic pricing (v7 quote engine, v8 wired into cart/checkout/order):
 * the single best live rule wins (highest priority, then lowest resulting
 * price). Discounts are capped at 90% and the price never goes below zero
 * or above the product's normal effective price. quote() is the one place
 * the effective price is computed: Cart::lines() calls it when a line is
 * added/shown and again at checkout (re-pricing), and OrderService stores
 * base_price / dynamic_adjustment / rule on the order-item snapshot, so
 * invoice and reports never recompute a historical price.
 */
class DynamicPricingService
{
    public const MAX_DISCOUNT_PERCENT = 90.0;

    /**
     * @return array{price:?int,base_price:?int,adjustment:int,rule_id:?int,rule_name:?string}
     *         adjustment = price - base_price (negative when a rule applies)
     */
    public static function quote(Product $product, int $quantity = 1, ?User $user = null, ?ProductVariant $variant = null): array
    {
        $base = $product->effectivePriceFor(max(1, $quantity), $user, $variant);
        $result = ['price' => $base, 'base_price' => $base, 'adjustment' => 0, 'rule_id' => null, 'rule_name' => null];
        if ($base === null || !Modules::enabled('dynamic_pricing')
            || !Schema::hasTable('dynamic_price_rules')) {
            return $result;
        }
        $audience = $user === null ? 'guest' : (Product::userIsB2b($user) ? 'b2b' : 'customer');
        $rules = DynamicPriceRule::live()
            ->where(fn ($q) => $q->whereNull('site_id')->orWhere('site_id', $product->site_id))
            ->where(fn ($q) => $q->where('product_id', $product->id)
                ->orWhere(fn ($w) => $w->whereNull('product_id')->where('category_id', $product->category_id)))
            ->whereIn('audience', ['all', $audience])
            ->where('min_quantity', '<=', max(1, $quantity))
            ->orderByDesc('priority')->get();

        $best = null;
        foreach ($rules as $rule) {
            $price = self::applyRule($base, $rule);
            if ($price === null || $price >= $base) continue;
            if ($best === null
                || $rule->priority > $best[0]->priority
                || ($rule->priority === $best[0]->priority && $price < $best[1])) {
                $best = [$rule, $price];
            }
        }
        if ($best !== null) {
            $result = ['price' => $best[1], 'base_price' => $base,
                'adjustment' => $best[1] - $base,
                'rule_id' => $best[0]->id, 'rule_name' => $best[0]->name];
        }
        return $result;
    }

    public static function priceFor(Product $product, int $quantity = 1, ?User $user = null, ?ProductVariant $variant = null): ?int
    {
        return self::quote($product, $quantity, $user, $variant)['price'];
    }

    /**
     * Checkout re-pricing review (v8): lines already carry fresh quotes
     * (Cart::lines recomputes), so compare against the unit prices captured
     * when each line was added and report changes instead of silently
     * charging a different amount.
     *
     * @param  iterable<array<string,mixed>>  $lines
     * @param  array<string,int>  $addedPrices  line key => unit price at add time
     * @return array<int,array{key:string,title:string,was:int,now:int}>
     */
    public static function priceChangesSinceAdd(iterable $lines, array $addedPrices): array
    {
        $changes = [];
        foreach ($lines as $line) {
            $key = (string) ($line['key'] ?? '');
            if (!isset($addedPrices[$key])) continue;
            $was = (int) $addedPrices[$key];
            $now = (int) $line['unit_price'];
            if ($was !== $now) {
                $changes[] = ['key' => $key, 'title' => (string) $line['product']->title,
                    'was' => $was, 'now' => $now];
            }
        }
        return $changes;
    }

    private static function applyRule(int $base, DynamicPriceRule $rule): ?int
    {
        if ($rule->fixed_price !== null) {
            return max(0, min($base, (int) $rule->fixed_price));
        }
        if ($rule->discount_percent === null) return null;
        $percent = max(0.0, min(self::MAX_DISCOUNT_PERCENT, (float) $rule->discount_percent));
        return max(0, (int) round($base * (100 - $percent) / 100));
    }
}
