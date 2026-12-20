<?php
namespace App\Support;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Services\AbandonedCartService;
use App\Services\Commerce\DynamicPricingService;
use App\Services\PaymentMethodService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Throwable;
/**
 * Session cart, scoped per site. Line keys are "productId" or
 * "productId:variantId"; legacy v3 sessions (productId => quantity) are
 * normalized transparently. Prices are always recomputed server-side from
 * the product/variant (sale window, B2B, tier pricing, and v8 dynamic
 * pricing rules) — never trusted from the session. The unit price seen
 * when a line was added is kept only to warn about changes at checkout.
 */
class Cart
{
    public const MAX_QUANTITY = 99;

    private static function key(string $name): string
    {
        return 'cart.'.(CurrentSite::id() ?? 'main').'.'.$name;
    }

    public static function lineKey(int $productId, ?int $variantId = null): string
    {
        return $variantId ? $productId.':'.$variantId : (string) $productId;
    }

    /** @return array{0:int,1:?int} [productId, variantId] */
    public static function parseLineKey(string|int $key): array
    {
        $parts = explode(':', (string) $key, 2);
        return [(int) $parts[0], isset($parts[1]) && $parts[1] !== '' ? (int) $parts[1] : null];
    }

    /**
     * Normalized items map: lineKey => quantity.
     * Accepts the legacy productId=>qty shape and defensive array values.
     *
     * @return array<string,int>
     */
    public static function items(): array
    {
        $raw = session(self::key('items'), []);
        if (!is_array($raw)) return [];
        $items = [];
        foreach ($raw as $key => $value) {
            $quantity = is_array($value) ? (int) ($value['quantity'] ?? 0) : (int) $value;
            if ($quantity <= 0) continue;
            [$productId, $variantId] = self::parseLineKey($key);
            if ($productId <= 0) continue;
            $lineKey = self::lineKey($productId, $variantId);
            $items[$lineKey] = min(self::MAX_QUANTITY, ($items[$lineKey] ?? 0) + $quantity);
        }
        return $items;
    }

    private static function putItems(array $items): void
    {
        session([self::key('items') => $items]);
    }

    public static function add(Product $product, int $quantity = 1, ProductVariant|int|null $variant = null): void
    {
        $variantId = $variant instanceof ProductVariant ? $variant->id : $variant;
        $items = self::items();
        $lineKey = self::lineKey($product->id, $variantId ?: null);
        $items[$lineKey] = max(1, min(self::MAX_QUANTITY, ($items[$lineKey] ?? 0) + $quantity));
        self::putItems($items);
        // V8: remember the effective unit price at add time (display/audit
        // only — checkout always re-prices server-side).
        $quote = DynamicPricingService::quote($product, $items[$lineKey], auth()->user(),
            $variant instanceof ProductVariant ? $variant : null);
        if ($quote['price'] !== null) {
            $added = self::addedPrices();
            $added[$lineKey] = $quote['price'];
            session([self::key('added_prices') => $added]);
        }
        self::recordAbandoned();
    }

    /** Update a line by key ("12" or "12:3"); quantity <= 0 removes it. */
    public static function update(string|int $key, int $quantity): void
    {
        [$productId, $variantId] = self::parseLineKey($key);
        if ($productId <= 0) return;
        $items = self::items();
        $lineKey = self::lineKey($productId, $variantId);
        if ($quantity <= 0) unset($items[$lineKey]);
        else $items[$lineKey] = min(self::MAX_QUANTITY, $quantity);
        self::putItems($items);
        self::recordAbandoned();
    }

    public static function updateLine(string|int $key, int $quantity): void
    {
        self::update($key, $quantity);
    }

    public static function remove(string|int $key): void { self::update($key, 0); }
    public static function removeLine(string|int $key): void { self::update($key, 0); }

    public static function clear(bool $forgetContact = false): void
    {
        $keys = [self::key('items'), self::key('coupon'), self::key('shipping_method_id'), self::key('city'), self::key('added_prices')];
        if ($forgetContact) $keys[] = self::key('contact');
        session()->forget($keys);
    }

    public static function putCoupon(?string $code): void
    {
        session([self::key('coupon') => $code]);
        self::recordAbandoned();
    }
    public static function putShippingMethod(?int $id): void { session([self::key('shipping_method_id') => $id]); }
    public static function putCity(?string $city): void { session([self::key('city') => $city]); }
    public static function city(): ?string
    {
        $city = session(self::key('city'));
        return $city !== null && trim((string) $city) !== '' ? trim((string) $city) : null;
    }

    /** Contact captured for abandoned-cart tracking / checkout prefill. */
    public static function putContact(?string $email = null, ?string $phone = null, ?string $name = null): void
    {
        $contact = array_filter([
            'email' => $email ? mb_strtolower(trim($email)) : null,
            'phone' => $phone ? trim($phone) : null,
            'name' => $name ? trim($name) : null,
        ], fn ($value) => $value !== null && $value !== '');
        if ($contact !== []) {
            session([self::key('contact') => array_merge(self::contact(), $contact)]);
        }
        self::recordAbandoned();
    }

    /** @return array{email?:string,phone?:string,name?:string} */
    public static function contact(): array
    {
        $contact = session(self::key('contact'), []);
        return is_array($contact) ? $contact : [];
    }

    /** @return array<string,int> line key => unit price when the line was added (v8) */
    public static function addedPrices(): array
    {
        $raw = session(self::key('added_prices'), []);
        return is_array($raw) ? array_map('intval', $raw) : [];
    }

    /** Accept the current (re-priced) unit prices after a checkout warning. */
    public static function acceptCurrentPrices(): void
    {
        $added = [];
        foreach (self::lines() as $line) $added[$line['key']] = (int) $line['unit_price'];
        session([self::key('added_prices') => $added]);
    }

    public static function count(): int { return array_sum(self::items()); }
    public static function isEmpty(): bool { return self::items() === []; }

    /**
     * Resolved cart lines. Unpublished products, inactive variants and
     * unpriced lines are dropped.
     *
     * @return Collection<int,array{key:string,product:Product,variant:?ProductVariant,quantity:int,unit_price:int,base_price:int,dynamic_adjustment:int,dynamic_rule_id:?int,dynamic_rule_name:?string,total:int,weight:float,product_type:string}>
     */
    public static function lines(): Collection
    {
        $items = self::items();
        if ($items === []) return collect();

        $productIds = [];
        $variantIds = [];
        foreach (array_keys($items) as $lineKey) {
            [$productId, $variantId] = self::parseLineKey($lineKey);
            $productIds[] = $productId;
            if ($variantId) $variantIds[] = $variantId;
        }

        $products = Product::published()->with('cover')
            ->whereIn('id', array_unique($productIds))->get()->keyBy('id');
        $variants = $variantIds !== [] && Schema::hasTable('product_variants')
            ? ProductVariant::whereIn('id', array_unique($variantIds))->get()->keyBy('id')
            : collect();
        $user = auth()->user();

        $lines = collect();
        foreach ($items as $lineKey => $quantity) {
            [$productId, $variantId] = self::parseLineKey($lineKey);
            $product = $products->get($productId);
            if (!$product) continue;
            $variant = null;
            if ($variantId) {
                $variant = $variants->get($variantId);
                if (!$variant || $variant->product_id !== $product->id || !$variant->is_active) continue;
            }
            // V8: effective price = base effective price + best dynamic rule.
            $quote = DynamicPricingService::quote($product, $quantity, $user, $variant);
            $unitPrice = $quote['price'];
            if ($unitPrice === null) continue;
            $lines->push([
                'key' => $lineKey,
                'product' => $product,
                'variant' => $variant,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'base_price' => $quote['base_price'] ?? $unitPrice,
                'dynamic_adjustment' => $quote['adjustment'],
                'dynamic_rule_id' => $quote['rule_id'],
                'dynamic_rule_name' => $quote['rule_name'],
                'total' => $unitPrice * $quantity,
                'weight' => (float) ($product->weight ?? 0) * $quantity,
                'product_type' => $product->productType(),
            ]);
        }
        return $lines->values();
    }

    public static function subtotal(): int { return (int) self::lines()->sum('total'); }

    /** Total cart weight in kilograms. */
    public static function totalWeight(): float
    {
        return (float) self::lines()->sum('weight');
    }

    /** True when at least one line needs physical delivery. */
    public static function needsShipping(): bool
    {
        return self::lines()->contains(fn (array $line) => $line['product']->needsShipping());
    }

    public static function coupon(): ?Coupon
    {
        $code = session(self::key('coupon'));
        return $code ? Coupon::where('code', $code)->first() : null;
    }

    public static function discount(): int
    {
        $contact = self::contact();
        return self::coupon()?->discountFor(
            self::subtotal(),
            auth()->user(),
            $contact['email'] ?? auth()->user()?->email,
            $contact['phone'] ?? auth()->user()?->phone,
        ) ?? 0;
    }

    /**
     * Tax amount. When commerce_tax_included is on, tax is extracted from
     * the discounted subtotal for display and NOT added to the total;
     * otherwise it is added on top. Shipping is not taxed.
     */
    public static function tax(): int
    {
        if (!Commerce::taxEnabled() || Commerce::taxRate() <= 0) return 0;
        $taxable = max(0, self::subtotal() - self::discount());
        $rate = Commerce::taxRate();
        return Commerce::taxIncluded()
            ? (int) round($taxable * $rate / (100 + $rate))
            : (int) round($taxable * $rate / 100);
    }

    public static function taxTotal(): int { return self::tax(); }

    /** Shipping methods that can serve the current cart weight/city. */
    public static function shippingMethods(?string $city = null): Collection
    {
        if (!self::needsShipping()) return collect();
        $weight = self::totalWeight();
        $city = $city ?? self::city();
        return ShippingMethod::active()->get()
            ->filter(fn (ShippingMethod $method) => $method->isAvailableFor($weight, $city))
            ->values();
    }

    public static function shippingMethod(?string $city = null): ?ShippingMethod
    {
        if (!self::needsShipping()) return null;
        $methods = self::shippingMethods($city);
        $selectedId = session(self::key('shipping_method_id'));
        return $methods->firstWhere('id', $selectedId ? (int) $selectedId : null)
            ?? $methods->first();
    }

    public static function shippingCost(?string $city = null): int
    {
        if (self::lines()->isEmpty() || !self::needsShipping()) return 0;
        $method = self::shippingMethod($city);
        if (!$method) return 0;
        return $method->costFor(
            self::subtotal() - self::discount(),
            self::totalWeight(),
            $city ?? self::city(),
        ) ?? 0;
    }

    public static function total(): int
    {
        $tax = Commerce::taxIncluded() ? 0 : self::tax();
        return max(0, self::subtotal() - self::discount() + $tax + self::shippingCost());
    }

    /** Amount payable right now for a payment method (deposit/installments). */
    public static function payableNow(?string $method = null): int
    {
        return PaymentMethodService::payableNow(
            self::total(),
            $method ?? Commerce::defaultPaymentMethod(),
        );
    }

    /** All totals in one array, for cart/checkout/mini-cart views. */
    public static function totals(): array
    {
        return [
            'count' => self::count(),
            'subtotal' => self::subtotal(),
            'discount' => self::discount(),
            'tax' => self::tax(),
            'tax_included' => Commerce::taxIncluded(),
            'shipping' => self::shippingCost(),
            'total' => self::total(),
            'weight' => self::totalWeight(),
            'needs_shipping' => self::needsShipping(),
            // V8: total saved by dynamic-pricing rules across all lines.
            'dynamic_savings' => (int) self::lines()->sum(
                fn (array $line) => -min(0, (int) $line['dynamic_adjustment']) * (int) $line['quantity']),
            'min_order_total' => Commerce::minOrderTotal(),
            'meets_minimum' => self::total() >= Commerce::minOrderTotal(),
        ];
    }

    /** Snapshot for abandoned-cart tracking when contact details exist. */
    public static function recordAbandoned(): void
    {
        try {
            AbandonedCartService::recordFromCart();
        } catch (Throwable) {
            // Tracking must never break the cart.
        }
    }
}
