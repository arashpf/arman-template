<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Product;
use App\Services\PaymentMethodService;
use App\Support\Cart;
use App\Support\Commerce;
use App\Support\Theme;
use Illuminate\Http\Request;
class CartController extends Controller
{
    /** Shared view data for cart / mini-cart. */
    private function cartData(): array
    {
        $totals = Cart::totals();
        return [
            'lines' => Cart::lines(),
            'subtotal' => $totals['subtotal'],
            'discount' => $totals['discount'],
            'tax' => $totals['tax'],
            'taxIncluded' => $totals['tax_included'],
            'shipping' => $totals['shipping'],
            'total' => $totals['total'],
            'totals' => $totals,
            'count' => $totals['count'],
            'coupon' => Cart::coupon(),
            'shippingMethods' => Cart::shippingMethods(),
            'shippingMethod' => Cart::shippingMethod(),
            'needsShipping' => $totals['needs_shipping'],
            'city' => Cart::city(),
            'contact' => Cart::contact(),
            'minOrderTotal' => $totals['min_order_total'],
            'meetsMinimum' => $totals['meets_minimum'],
            'paymentMethods' => PaymentMethodService::options($totals['total']),
            'paymentOptions' => PaymentMethodService::options($totals['total']),
            'commerce' => Commerce::settings(),
            'buyButtonText' => Commerce::buyButtonText(),
            'miniCartEnabled' => Commerce::miniCartEnabled(),
            'dynamicSavings' => $totals['dynamic_savings'] ?? 0,
        ];
    }

    public function index()
    {
        return view(Theme::view('shop.cart'), $this->cartData());
    }

    /** JSON payload for the mini-cart drawer. */
    public function miniCart()
    {
        abort_unless(Commerce::miniCartEnabled(), 404);
        return response()->json($this->miniCartPayload());
    }

    private function miniCartPayload(): array
    {
        $totals = Cart::totals();
        return [
            'count' => $totals['count'],
            'subtotal' => $totals['subtotal'],
            'discount' => $totals['discount'],
            'tax' => $totals['tax'],
            'shipping' => $totals['shipping'],
            'total' => $totals['total'],
            'lines' => Cart::lines()->map(fn (array $line) => [
                'key' => $line['key'],
                'product_id' => $line['product']->id,
                'variant_id' => $line['variant']?->id,
                'title' => $line['product']->title,
                'variant_label' => $line['variant']?->label(),
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_price'],
                'base_price' => $line['base_price'] ?? $line['unit_price'],
                'dynamic_adjustment' => $line['dynamic_adjustment'] ?? 0,
                'dynamic_rule_name' => $line['dynamic_rule_name'] ?? null,
                'total' => $line['total'],
                'url' => route('products.show', $line['product']->slug),
            ])->values(),
        ];
    }

    public function add(Request $request, string $slug)
    {
        $product = Product::published()->where('slug', $slug)->firstOrFail();
        $quantity = max(1, min(Cart::MAX_QUANTITY, (int) $request->input('quantity', 1)));

        $variant = null;
        if ($request->filled('variant_id')) {
            $variant = $product->activeVariants()->find($request->input('variant_id'));
            if (!$variant) {
                return $this->addError($request, 'گزینه انتخاب‌شده معتبر نیست.');
            }
        } elseif ($product->productType() === 'variable' && $product->activeVariants()->exists()) {
            return $this->addError($request, 'لطفاً یکی از گزینه‌های محصول را انتخاب کنید.');
        }

        if (!$product->canBuy($variant, $quantity, $request->user())) {
            $message = $product->effectivePriceFor($quantity, $request->user(), $variant) === null
                ? 'برای این محصول قیمت ثبت نشده است.'
                : (!$product->inStock($quantity, $variant)
                    ? 'موجودی محصول کافی نیست.'
                    : 'خرید این محصول در حال حاضر فعال نیست.');
            return $this->addError($request, $message);
        }

        // Adding on top of an existing line must not exceed stock.
        $existing = Cart::items()[Cart::lineKey($product->id, $variant?->id)] ?? 0;
        if (!$product->inStock($existing + $quantity, $variant)) {
            return $this->addError($request, 'موجودی محصول کافی نیست.');
        }

        Cart::add($product, $quantity, $variant);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'محصول به سبد خرید اضافه شد.',
                'cart' => $this->miniCartPayload(),
            ]);
        }

        $redirect = match (Commerce::afterAddToCart()) {
            'checkout' => redirect()->route('checkout.create'),
            'stay' => back(),
            default => redirect()->route('cart.index'),
        };
        return $redirect->with('success', 'محصول به سبد خرید اضافه شد.');
    }

    private function addError(Request $request, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 422);
        }
        return back()->with('error', $message);
    }

    /**
     * Quantities are keyed by line key: quantities[12]=2, quantities[12:3]=1
     * (legacy product-id keys keep working).
     */
    public function update(Request $request)
    {
        foreach ((array) $request->input('quantities', []) as $key => $quantity) {
            Cart::update((string) $key, (int) $quantity);
        }
        if ($request->filled('shipping_method_id')) {
            Cart::putShippingMethod((int) $request->input('shipping_method_id'));
        }
        if ($request->has('city')) {
            Cart::putCity($request->input('city') ?: null);
        }
        if ($request->filled('email') || $request->filled('phone')) {
            $request->validate([
                'email' => ['nullable','email','max:190'],
                'phone' => ['nullable','string','max:30'],
            ]);
            Cart::putContact($request->input('email'), $request->input('phone'), $request->input('name'));
        }
        if ($request->expectsJson()) {
            return response()->json(['cart' => $this->miniCartPayload()]);
        }
        return back()->with('success', 'سبد خرید به‌روزرسانی شد.');
    }

    /** $key is a line key: product id, or "productId:variantId". */
    public function remove(Request $request, string $key)
    {
        Cart::remove($key);
        if ($request->expectsJson()) {
            return response()->json(['cart' => $this->miniCartPayload()]);
        }
        return back()->with('success', 'محصول از سبد حذف شد.');
    }

    public function clear(Request $request)
    {
        Cart::clear();
        if ($request->expectsJson()) {
            return response()->json(['cart' => $this->miniCartPayload()]);
        }
        return back()->with('success', 'سبد خرید خالی شد.');
    }

    public function applyCoupon(Request $request)
    {
        $request->validate(['code' => ['required','string','max:60']]);
        $coupon = Coupon::where('code', trim($request->input('code')))->first();
        $contact = Cart::contact();
        if (!$coupon || !$coupon->isUsableFor(
            Cart::subtotal(),
            $request->user(),
            $contact['email'] ?? $request->user()?->email,
            $contact['phone'] ?? $request->user()?->phone,
        )) {
            return back()->with('error', 'کد تخفیف معتبر نیست یا شرایط استفاده را ندارد.');
        }
        Cart::putCoupon($coupon->code);
        return back()->with('success', 'کد تخفیف اعمال شد.');
    }

    public function removeCoupon()
    {
        Cart::putCoupon(null);
        return back()->with('success', 'کد تخفیف حذف شد.');
    }

    /**
     * Capture email/phone from the mini-cart / cart page. Feeds the
     * abandoned-cart snapshot when that feature is enabled.
     */
    public function captureContact(Request $request)
    {
        $data = $request->validate([
            'email' => ['nullable','email','max:190'],
            'phone' => ['nullable','string','max:30'],
            'name' => ['nullable','string','max:120'],
        ]);
        if (empty($data['email']) && empty($data['phone'])) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'ایمیل یا شماره تماس را وارد کنید.'], 422);
            }
            return back()->with('error', 'ایمیل یا شماره تماس را وارد کنید.');
        }
        Cart::putContact($data['email'] ?? null, $data['phone'] ?? null, $data['name'] ?? null);
        if ($request->expectsJson()) {
            return response()->json(['message' => 'اطلاعات تماس ثبت شد.', 'cart' => $this->miniCartPayload()]);
        }
        return back()->with('success', 'اطلاعات تماس ثبت شد.');
    }
}
