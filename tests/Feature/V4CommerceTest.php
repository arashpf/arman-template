<?php
namespace Tests\Feature;
use App\Models\AbandonedCart;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentMethodService;
use App\Services\ProfileApplier;
use App\Support\Cart;
use App\Support\Commerce;
use Database\Seeders\CmsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
/**
 * V4 commerce backend. Assumes routes gate on capabilities
 * (commerce:cart / commerce:quote) instead of profile/module, per the
 * route list handed to the coordinator.
 */
class V4CommerceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
        $this->seed(CmsSeeder::class);
    }

    private function commerce(array $settings): void
    {
        foreach ($settings as $key => $value) {
            Setting::set($key, is_array($value) ? json_encode($value) : (string) $value, 'commerce');
        }
    }

    private function product(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'title' => 'محصول تست', 'price' => 100000, 'is_published' => true,
        ], $attributes));
    }

    private function checkoutPayload(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'علی رضایی',
            'customer_phone' => '09120000000',
            'customer_email' => 'ali@example.com',
            'city' => 'تهران',
            'address' => 'تهران، خیابان نمونه، پلاک ۱',
        ], $overrides);
    }

    public function test_cart_can_be_enabled_on_industrial_profile(): void
    {
        ProfileApplier::apply('industrial');
        $this->assertFalse(Commerce::canBuy());
        $this->assertTrue(Commerce::canQuote());

        // The cart is profile-independent: one capability switch is enough,
        // even though the industrial profile keeps the shop module off.
        $this->commerce(['commerce_cart_enabled' => '1', 'commerce_show_prices' => '1']);
        $this->assertTrue(Commerce::canBuy());
        $this->assertTrue(Commerce::canQuote());

        $product = $this->product(['title' => 'دستگاه صنعتی قابل خرید']);
        $this->post('/cart/add/'.$product->slug, ['quantity' => 2])
            ->assertRedirect('/cart');
        $this->get('/cart')->assertOk()->assertSee('دستگاه صنعتی قابل خرید');
        $this->assertSame(2, Cart::count());
    }

    public function test_legacy_mode_derivation_still_applies_without_new_keys(): void
    {
        $this->commerce(['commerce_mode' => 'catalog']);
        $this->assertFalse(Commerce::canBuy());
        $this->assertFalse(Commerce::canQuote());
        $this->assertFalse(Commerce::showsPrice());

        $this->commerce(['commerce_mode' => 'showcase_price']);
        $this->assertFalse(Commerce::canBuy());
        $this->assertTrue(Commerce::showsPrice());
    }

    public function test_quote_and_direct_can_coexist_per_product(): void
    {
        $this->commerce([
            'commerce_cart_enabled' => '1',
            'commerce_quote_enabled' => '1',
            'commerce_show_prices' => '1',
        ]);
        $both = $this->product(['title' => 'خرید و استعلام', 'purchase_mode' => 'both']);
        $quoteOnly = $this->product(['title' => 'فقط استعلام', 'purchase_mode' => 'quote']);
        $none = $this->product(['title' => 'نمایشی', 'purchase_mode' => 'none']);

        $this->assertTrue($both->canBuy());
        $this->assertTrue($both->canQuote());
        $this->assertFalse($quoteOnly->canBuy());
        $this->assertTrue($quoteOnly->canQuote());
        $this->assertFalse($none->canBuy());
        $this->assertFalse($none->canQuote());

        $this->post('/products/'.$both->slug.'/quote', [
            'name' => 'مدیر خرید', 'phone' => '09120000000', 'quantity' => 3,
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('product_quotes', ['product_id' => $both->id, 'status' => 'new']);

        $this->post('/cart/add/'.$both->slug)->assertRedirect('/cart');
        $this->post('/cart/add/'.$quoteOnly->slug)->assertSessionHas('error');
    }

    public function test_variant_lines_and_legacy_session_cart(): void
    {
        $this->commerce(['commerce_cart_enabled' => '1', 'commerce_show_prices' => '1']);
        $product = $this->product([
            'title' => 'محصول متغیر', 'product_type' => 'variable', 'price' => null,
        ]);
        $small = $product->variants()->create([
            'name' => 'کوچک', 'sku' => 'VAR-S', 'price' => 80000,
            'attributes' => ['سایز' => 'S'], 'is_active' => true,
        ]);
        $large = $product->variants()->create([
            'name' => 'بزرگ', 'sku' => 'VAR-L', 'price' => 120000, 'sale_price' => 110000,
            'attributes' => ['سایز' => 'L'], 'manage_stock' => true, 'stock' => 5,
            'is_active' => true,
        ]);
        $this->assertTrue($product->canBuy());

        // Variable products require a variant choice.
        $this->post('/cart/add/'.$product->slug)->assertSessionHas('error');

        $this->post('/cart/add/'.$product->slug, ['variant_id' => $large->id, 'quantity' => 2])
            ->assertRedirect('/cart');
        $line = Cart::lines()->first();
        $this->assertSame($product->id.':'.$large->id, $line['key']);
        $this->assertSame(110000, $line['unit_price']);
        $this->assertSame(220000, $line['total']);

        // Legacy v3 session shape (productId => quantity) still resolves.
        $plain = $this->product(['title' => 'محصول ساده', 'price' => 50000]);
        session(['cart.'.(\App\Support\CurrentSite::id() ?? 'main').'.items' => [$plain->id => 3]]);
        $this->assertSame(150000, Cart::subtotal());
        $this->assertSame($small->product_id, $product->id);
    }

    public function test_timed_sale_tier_and_b2b_pricing(): void
    {
        $product = $this->product([
            'price' => 100000, 'sale_price' => 70000,
            'sale_starts_at' => now()->subDay(), 'sale_ends_at' => now()->addDay(),
            'b2b_price' => 60000,
            'tier_prices' => [['min_quantity' => 10, 'price' => 65000]],
        ]);
        $this->assertSame(70000, $product->effectivePrice());
        $this->assertSame(65000, $product->effectivePriceFor(10));

        $b2b = User::factory()->create();
        $b2b->forceFill(['is_b2b' => true])->save();
        $this->assertSame(60000, $product->effectivePriceFor(1, $b2b));

        $product->update(['sale_ends_at' => now()->subHour()]);
        $this->assertSame(100000, $product->fresh()->effectivePrice());
    }

    public function test_tax_shipping_by_weight_and_city_and_coupon_caps(): void
    {
        $this->commerce([
            'commerce_cart_enabled' => '1',
            'commerce_tax_enabled' => '1',
            'commerce_tax_rate' => '10',
            'commerce_tax_included' => '0',
        ]);
        ShippingMethod::create(['title' => 'سبک', 'cost' => 10000, 'max_weight' => 1, 'is_active' => true]);
        ShippingMethod::create([
            'title' => 'سنگین تهران', 'cost' => 50000, 'min_weight' => 1,
            'cities' => ['تهران'], 'delivery_days' => 2, 'is_active' => true,
        ]);
        $coupon = Coupon::create([
            'code' => 'HALF', 'type' => 'percent', 'value' => 50,
            'max_discount' => 30000, 'usage_limit_per_user' => 1, 'is_active' => true,
        ]);
        $product = $this->product(['price' => 100000, 'weight' => 2]);

        Cart::add($product, 2);
        Cart::putCity('تهران');
        Cart::putCoupon('HALF');

        $this->assertSame(200000, Cart::subtotal());
        $this->assertSame(30000, Cart::discount()); // capped by max_discount
        $this->assertSame(17000, Cart::tax());      // 10% of 170000
        $this->assertSame(50000, Cart::shippingCost());
        $this->assertSame(237000, Cart::total());

        // Per-user coupon limit: a previous redemption blocks reuse.
        $user = User::factory()->create();
        CouponUsage::create(['coupon_id' => $coupon->id, 'user_id' => $user->id, 'discount_amount' => 30000]);
        $this->actingAs($user);
        $this->assertSame(0, Cart::discount());
    }

    public function test_offline_receipt_review_then_stock_and_coupon_applied_once(): void
    {
        Storage::fake('local');
        $this->commerce([
            'commerce_cart_enabled' => '1',
            'commerce_payment_methods' => ['offline'],
            'commerce_offline_payment_instructions' => 'به کارت نمونه واریز کنید.',
        ]);
        ShippingMethod::create(['title' => 'پستی', 'cost' => 0, 'is_active' => true]);
        Coupon::create(['code' => 'OFF10', 'type' => 'percent', 'value' => 10, 'is_active' => true]);
        $product = $this->product(['price' => 100000, 'manage_stock' => true, 'stock' => 5]);

        $this->post('/cart/add/'.$product->slug);
        $this->post('/cart/coupon', ['code' => 'OFF10']);
        $this->post('/checkout', $this->checkoutPayload([
            'payment_method' => 'offline',
            'receipt' => UploadedFile::fake()->create('receipt.pdf', 20, 'application/pdf'),
        ]))->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame('awaiting_review', $order->status);
        $this->assertSame(90000, $order->total);
        $this->assertFalse($order->isPaid());
        // Nothing is reserved while the receipt is under review.
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame(0, Coupon::first()->used_count);

        $payment = Payment::where('gateway', 'offline')->firstOrFail();
        $this->assertSame('pending_review', $payment->status);
        Storage::disk('local')->assertExists($payment->receipt_path);

        OrderService::confirmOfflinePayment($payment);
        $order->refresh();
        $this->assertTrue($order->isPaid());
        $this->assertSame(90000, $order->paid_amount);
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertSame(1, Coupon::first()->used_count);
        $this->assertDatabaseHas('coupon_usages', ['order_id' => $order->id]);

        // Confirmation replay must not double-apply anything.
        OrderService::confirmOfflinePayment($payment->fresh());
        OrderService::markPaid($order->fresh(), $payment->fresh());
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertSame(1, Coupon::first()->used_count);
    }

    public function test_deposit_charges_only_deposit_now_via_gateway(): void
    {
        $this->commerce([
            'commerce_cart_enabled' => '1',
            'commerce_payment_methods' => ['deposit', 'zibal'],
            'commerce_deposit_percent' => '30',
        ]);
        ShippingMethod::create(['title' => 'پستی', 'cost' => 0, 'is_active' => true]);
        $product = $this->product(['price' => 100000, 'manage_stock' => true, 'stock' => 3]);
        Setting::set('zibal_merchant', 'test-merchant', 'payment');
        Http::fake([
            'gateway.zibal.ir/v1/request' => Http::response(['result' => 100, 'trackId' => 777]),
            'gateway.zibal.ir/v1/verify' => Http::response([
                'result' => 100, 'amount' => 30000 * 10, 'refNumber' => 555,
            ]),
        ]);

        $this->post('/cart/add/'.$product->slug);
        $this->post('/checkout', $this->checkoutPayload(['payment_method' => 'deposit']))
            ->assertRedirect('https://gateway.zibal.ir/start/777');

        $order = Order::firstOrFail();
        $this->assertSame(30000, $order->deposit_amount);
        $this->assertSame(30000, Payment::firstOrFail()->amount);

        $this->get('/payment/callback?trackId=777&success=1')
            ->assertRedirect('/checkout/done/'.$order->number);
        $order->refresh();
        $this->assertSame('partially_paid', $order->status);
        $this->assertFalse($order->isPaid());
        $this->assertSame(30000, $order->paid_amount);
        $this->assertSame(70000, $order->balanceDue());
        // Confirmed deposit reserves stock.
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_installments_schedule_and_first_payment_allocation(): void
    {
        Storage::fake('local');
        $this->commerce([
            'commerce_cart_enabled' => '1',
            'commerce_payment_methods' => ['installments'],
            'commerce_installment_count' => '4',
        ]);
        ShippingMethod::create(['title' => 'پستی', 'cost' => 0, 'is_active' => true]);
        $product = $this->product(['price' => 100000]);
        $this->assertSame(25000, PaymentMethodService::payableNow(100000, 'installments'));

        $this->post('/cart/add/'.$product->slug);
        $this->post('/checkout', $this->checkoutPayload([
            'payment_method' => 'installments',
            'receipt' => UploadedFile::fake()->create('receipt.pdf', 20, 'application/pdf'),
        ]))->assertRedirect();

        $order = Order::with('installments')->firstOrFail();
        $this->assertCount(4, $order->installments);
        $this->assertSame(100000, (int) $order->installments->sum('amount'));

        $payment = Payment::where('gateway', 'offline')->firstOrFail();
        $this->assertSame(25000, $payment->amount);
        OrderService::confirmOfflinePayment($payment);

        $order->refresh()->load('installments');
        $this->assertSame('partially_paid', $order->status);
        $this->assertSame('paid', $order->installments[0]->status);
        $this->assertSame('pending', $order->installments[1]->status);
        $this->assertSame(75000, $order->balanceDue());
    }

    public function test_minimum_order_and_guest_checkout_rules(): void
    {
        $this->commerce([
            'commerce_cart_enabled' => '1',
            'commerce_payment_methods' => ['cod'],
            'commerce_min_order_total' => '500000',
            'commerce_guest_checkout' => '1',
        ]);
        ShippingMethod::create(['title' => 'پستی', 'cost' => 0, 'is_active' => true]);
        $product = $this->product(['price' => 100000, 'manage_stock' => true, 'stock' => 2]);
        $this->post('/cart/add/'.$product->slug);

        // Below the minimum: rejected, no order created.
        $this->post('/checkout', $this->checkoutPayload(['payment_method' => 'cod']))
            ->assertSessionHas('error');
        $this->assertSame(0, Order::count());

        // Guest checkout off: guests are sent to login.
        $this->commerce(['commerce_min_order_total' => '0', 'commerce_guest_checkout' => '0']);
        $this->post('/checkout', $this->checkoutPayload(['payment_method' => 'cod']))
            ->assertRedirect('/account/login');
        $this->assertSame(0, Order::count());

        // Guest checkout on + COD: accepted, stock reserved, unpaid.
        $this->commerce(['commerce_guest_checkout' => '1']);
        $this->post('/checkout', $this->checkoutPayload(['payment_method' => 'cod']))
            ->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertNull($order->user_id);
        $this->assertSame('processing', $order->status);
        $this->assertFalse($order->isPaid());
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_dynamic_checkout_fields_are_validated_and_stored(): void
    {
        $this->commerce([
            'commerce_cart_enabled' => '1',
            'commerce_payment_methods' => ['cod'],
            'commerce_checkout_fields' => [
                ['key' => 'customer_name', 'label' => 'نام', 'type' => 'text', 'required' => true, 'enabled' => true],
                ['key' => 'customer_phone', 'label' => 'تلفن', 'type' => 'tel', 'required' => true, 'enabled' => true],
                ['key' => 'delivery_slot', 'label' => 'بازه تحویل', 'type' => 'select', 'required' => true, 'enabled' => true, 'options' => ['morning', 'evening']],
                ['key' => 'address', 'label' => 'نشانی', 'type' => 'textarea', 'required' => false, 'enabled' => true],
            ],
        ]);
        ShippingMethod::create(['title' => 'پستی', 'cost' => 0, 'is_active' => true]);
        $product = $this->product(['price' => 100000]);
        $this->post('/cart/add/'.$product->slug);

        $this->post('/checkout', [
            'customer_name' => 'سارا', 'customer_phone' => '09120000000',
            'delivery_slot' => 'midnight', 'payment_method' => 'cod',
        ])->assertSessionHasErrors('delivery_slot');

        $this->post('/checkout', [
            'customer_name' => 'سارا', 'customer_phone' => '09120000000',
            'delivery_slot' => 'morning', 'payment_method' => 'cod',
        ])->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame('morning', $order->checkout_fields['delivery_slot']);
        $this->assertSame('بازه تحویل', $order->checkout_fields['_labels']['delivery_slot']);
    }

    public function test_abandoned_cart_capture_and_recovery(): void
    {
        $this->commerce([
            'commerce_cart_enabled' => '1',
            'commerce_abandoned_cart_enabled' => '1',
            'commerce_payment_methods' => ['cod'],
        ]);
        ShippingMethod::create(['title' => 'پستی', 'cost' => 0, 'is_active' => true]);
        $product = $this->product(['price' => 100000]);

        $this->post('/cart/add/'.$product->slug);
        $this->post('/cart/contact', ['email' => 'lead@example.com'])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('abandoned_carts', [
            'email' => 'lead@example.com', 'recovered_at' => null,
        ]);

        $this->post('/checkout', $this->checkoutPayload([
            'customer_email' => 'lead@example.com', 'payment_method' => 'cod',
        ]))->assertRedirect();
        $this->assertNotNull(AbandonedCart::firstOrFail()->recovered_at);
    }

    public function test_invoice_token_and_digital_download_after_full_payment(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('downloads/book.pdf', 'PDF-CONTENT');
        $this->commerce([
            'commerce_cart_enabled' => '1',
            'commerce_payment_methods' => ['offline'],
        ]);
        $product = $this->product([
            'title' => 'کتاب دیجیتال', 'product_type' => 'digital',
            'price' => 50000, 'downloadable_file_path' => 'downloads/book.pdf',
        ]);
        $this->assertFalse($product->needsShipping());

        $this->post('/cart/add/'.$product->slug);
        $this->post('/checkout', $this->checkoutPayload([
            'payment_method' => 'offline',
            'receipt' => UploadedFile::fake()->create('receipt.pdf', 20, 'application/pdf'),
        ]))->assertRedirect();

        $order = Order::with('items')->firstOrFail();
        $this->assertSame(0, $order->shipping_total);
        $token = $order->ensureInvoiceToken();
        $itemId = $order->items->first()->id;

        // Invoice opens with the guest token, not with a wrong one.
        $this->get('/invoice/'.$order->number.'?token='.$token)->assertOk();
        $this->flushSession();
        $this->get('/invoice/'.$order->number.'?token=wrong-token')->assertForbidden();

        // Download stays locked until the receipt is confirmed.
        $this->get('/download/'.$order->number.'/'.$itemId.'?token='.$token)
            ->assertForbidden();
        OrderService::confirmOfflinePayment(Payment::where('gateway', 'offline')->firstOrFail());
        $this->get('/download/'.$order->number.'/'.$itemId.'?token='.$token)
            ->assertOk()->assertDownload();
    }
}
