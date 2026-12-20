<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\InvoiceService;
use App\Services\OrderService;
use App\Services\PaymentMethodService;
use App\Services\ZibalGateway;
use App\Support\Cart;
use App\Support\Commerce;
use App\Support\Theme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use RuntimeException;
class CheckoutController extends Controller
{
    private function checkoutData(): array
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
            'coupon' => Cart::coupon(),
            'shippingMethods' => Cart::shippingMethods(),
            'shippingMethod' => Cart::shippingMethod(),
            'needsShipping' => $totals['needs_shipping'],
            'checkoutFields' => Commerce::checkoutFields(),
            'paymentMethods' => PaymentMethodService::options($totals['total']),
            'paymentOptions' => PaymentMethodService::options($totals['total']),
            'defaultPaymentMethod' => Commerce::defaultPaymentMethod(),
            'guestCheckout' => Commerce::guestCheckout(),
            'minOrderTotal' => $totals['min_order_total'],
            'meetsMinimum' => $totals['meets_minimum'],
            'depositPercent' => Commerce::depositPercent(),
            'installmentCount' => Commerce::installmentCount(),
            'contact' => Cart::contact(),
            'commerce' => Commerce::settings(),
            'user' => auth()->user(),
            'idempotencyKey' => session('checkout_idempotency_key')
                ?: tap(\Illuminate\Support\Str::random(40), fn ($k) => session(['checkout_idempotency_key' => $k])),
            // V8 checkout re-pricing review: unit prices that changed
            // since the line was added (dynamic rules / sale windows).
            'priceChanges' => \App\Services\Commerce\DynamicPricingService::priceChangesSinceAdd(
                Cart::lines(), Cart::addedPrices()),
            'dynamicSavings' => $totals['dynamic_savings'] ?? 0,
            'walletBalance' => auth()->user() ? \App\Services\Commerce\WalletService::balance(auth()->user()) : 0,
            'loyaltyBalance' => auth()->user() ? \App\Services\Commerce\LoyaltyService::balance(auth()->user()) : 0,
            'loyaltyPointValue' => \App\Services\Commerce\LoyaltyService::pointValue(),
        ];
    }

    public function create()
    {
        if (Cart::lines()->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'سبد خرید خالی است.');
        }
        if (!Commerce::guestCheckout() && !auth()->check()) {
            return $this->loginRedirect();
        }
        return view(Theme::view('shop.checkout'), $this->checkoutData());
    }

    public function store(Request $request, ZibalGateway $gateway)
    {
        // Double submit / refresh after placing the order: same key, same order.
        $idempotencyKey = trim((string) $request->input('idempotency_key', ''));
        if ($idempotencyKey !== '' && \Illuminate\Support\Facades\Schema::hasColumn('orders', 'idempotency_key')) {
            $existing = Order::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                session(['last_order_number' => $existing->number]);
                return redirect()->route('checkout.done', $existing->number)
                    ->with('success', 'سفارش شما قبلاً با همین درخواست ثبت شده است.');
            }
        }
        if (Cart::lines()->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'سبد خرید خالی است.');
        }
        if (!Commerce::guestCheckout() && !$request->user()) {
            return $this->loginRedirect();
        }

        [$data, $paymentMethod] = $this->validateCheckout($request);

        // City/shipping choices affect totals, so apply them before pricing.
        if (array_key_exists('city', $data)) Cart::putCity($data['city'] ?: null);
        if ($request->filled('shipping_method_id')) {
            Cart::putShippingMethod((int) $request->input('shipping_method_id'));
        }
        Cart::putContact($data['customer_email'] ?? null, $data['customer_phone'] ?? null, $data['customer_name'] ?? null);

        if (Cart::needsShipping() && Cart::shippingMethods()->isEmpty()) {
            return back()->withInput()->with('error', 'روش ارسال مناسبی برای شهر/وزن سفارش شما وجود ندارد.');
        }
        if (Cart::total() < Commerce::minOrderTotal()) {
            return back()->withInput()->with('error',
                'حداقل مبلغ سفارش '.\App\Support\Persian::price(Commerce::minOrderTotal()).' است.');
        }
        // V8: if re-pricing raised a unit price since add-to-cart, the
        // customer must explicitly confirm the new price (price drops
        // pass through silently in their favour).
        $priceIncreases = array_filter(
            \App\Services\Commerce\DynamicPricingService::priceChangesSinceAdd(Cart::lines(), Cart::addedPrices()),
            fn (array $change) => $change['now'] > $change['was']);
        if ($priceIncreases !== [] && !$request->boolean('confirm_price_change')) {
            $names = implode('»، «', array_column($priceIncreases, 'title'));
            return back()->withInput()->with('price_change_warning',
                'قیمت «'.$names.'» از زمان افزودن به سبد تغییر کرده است؛ قیمت‌های جدید را بررسی و تأیید کنید.');
        }
        if ($request->boolean('confirm_price_change')) Cart::acceptCurrentPrices();
        foreach (Cart::lines() as $line) {
            if (!$line['product']->inStock($line['quantity'], $line['variant'])) {
                return back()->withInput()->with('error', 'موجودی «'.$line['product']->title.'» کافی نیست.');
            }
        }
        $coupon = Cart::coupon();
        if ($coupon && !$coupon->isUsableFor(
            Cart::subtotal(),
            $request->user(),
            $data['customer_email'] ?? null,
            $data['customer_phone'] ?? null,
        )) {
            return back()->withInput()->with('error', 'کد تخفیف دیگر معتبر نیست؛ آن را حذف یا کد دیگری وارد کنید.');
        }

        $request->validate([
            'use_wallet' => ['nullable', 'boolean'],
            'gift_card_code' => ['nullable', 'string', 'max:40'],
            'loyalty_points' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
        ]);
        try {
            $order = OrderService::createFromCart(
                $data,
                $paymentMethod,
                $request->file('receipt'),
                $request->user(),
                $idempotencyKey !== '' ? $idempotencyKey : null,
                [
                    'use_wallet' => $request->boolean('use_wallet'),
                    'gift_card_code' => $request->input('gift_card_code'),
                    'loyalty_points' => (int) $request->input('loyalty_points', 0),
                ],
            );
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        session(['last_order_number' => $order->number]);
        session()->forget('checkout_idempotency_key');
        Cart::clear();

        return $this->afterOrderPlaced($order, $paymentMethod, $gateway, $request->hasFile('receipt'));
    }

    /** Route the customer after order creation, per payment method. */
    private function afterOrderPlaced(Order $order, string $paymentMethod, ZibalGateway $gateway, bool $receiptUploaded)
    {
        $done = redirect()->route('checkout.done', $order->number);

        if ($order->total <= 0 || $order->balanceDue() <= 0) {
            if (!$order->isPaid()) OrderService::markPaid($order);
            return $done->with('success', 'سفارش شما ثبت و پرداخت‌شده محسوب شد.');
        }
        if ($paymentMethod === 'cod') {
            $message = 'سفارش ثبت شد و در حال آماده‌سازی است؛ مبلغ هنگام تحویل پرداخت می‌شود.';
            if (Commerce::codInstructions()) $message .= ' '.Commerce::codInstructions();
            return $done->with('success', $message);
        }
        if ($paymentMethod === 'offline' || $receiptUploaded) {
            return $done->with('success', $receiptUploaded
                ? 'سفارش ثبت شد و رسید پرداخت برای بررسی ارسال شد.'
                : 'سفارش ثبت شد. لطفاً مبلغ را واریز و رسید را از صفحه سفارش ارسال کنید.');
        }

        $payableNow = min(
            PaymentMethodService::payableNow((int) $order->total, $paymentMethod),
            $order->balanceDue()
        );
        if ($payableNow <= 0) {
            return $done->with('success', 'سفارش شما ثبت شد.');
        }
        if (!$gateway->isConfigured()) {
            return $done->with('success', 'سفارش ثبت شد. درگاه پرداخت هنوز تنظیم نشده؛ برای پرداخت با فروشگاه هماهنگ کنید.');
        }
        try {
            return redirect()->away($gateway->request($order, route('payment.callback'), $payableNow));
        } catch (RuntimeException $e) {
            return $done->with('error', $e->getMessage());
        }
    }

    /**
     * Pay the remaining balance / next installment / deposit remainder of an
     * existing order through the gateway. Owner or invoice-token access.
     */
    public function pay(Request $request, string $number, ZibalGateway $gateway)
    {
        $order = $this->authorizeOrder($request, $number);
        if ($order->isPaid() || $order->balanceDue() <= 0) {
            return redirect()->route('checkout.done', $order->number)
                ->with('success', 'این سفارش پرداخت‌شده است.');
        }
        $amount = $order->balanceDue();
        $next = $order->nextInstallment();
        if ($next) $amount = min($amount, $next->balanceDue());
        elseif ($order->depositDue() > 0) $amount = min($amount, $order->depositDue());

        if (!$gateway->isConfigured()) {
            return back()->with('error', 'درگاه پرداخت تنظیم نشده است.');
        }
        $shortages = OrderService::stockShortages($order);
        if ($shortages) {
            return back()->with('error', 'موجودی «'.implode('»، «', $shortages).'» دیگر کافی نیست؛ پیش از پرداخت با فروشگاه هماهنگ کنید.');
        }
        session(['last_order_number' => $order->number]);
        try {
            return redirect()->away($gateway->request($order, route('payment.callback'), $amount));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /** Pay one specific installment through the gateway (owner only). */
    public function payInstallment(Request $request, int $installment, ZibalGateway $gateway)
    {
        $row = \App\Models\Installment::with('order')->findOrFail($installment);
        $order = $row->order;
        abort_unless($order && $order->user_id !== null && auth()->id() === $order->user_id, 403);
        if ($row->balanceDue() <= 0 || $order->isPaid()) {
            return back()->with('success', 'این قسط پرداخت‌شده است.');
        }
        if (!$gateway->isConfigured()) {
            return back()->with('error', 'درگاه پرداخت تنظیم نشده است؛ رسید واریز را ارسال کنید.');
        }
        session(['last_order_number' => $order->number]);
        try {
            return redirect()->away($gateway->request(
                $order,
                route('payment.callback'),
                min($row->balanceDue(), $order->balanceDue()),
            ));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /** Upload an offline receipt for an existing order (balance/installment). */
    public function uploadReceipt(Request $request, string $number)
    {
        $order = $this->authorizeOrder($request, $number);
        $request->validate([
            'receipt' => ['required','file','mimes:jpg,jpeg,png,webp,pdf','max:5120'],
        ], [], ['receipt' => 'رسید پرداخت']);
        if ($order->isPaid()) {
            return back()->with('success', 'این سفارش پرداخت‌شده است.');
        }
        try {
            OrderService::attachOfflineReceipt($order, $request->file('receipt'));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', 'رسید پرداخت برای بررسی ارسال شد.');
    }

    public function done(Request $request, string $number)
    {
        $order = $this->authorizeOrder($request, $number);
        $order->load(['items.product', 'items.variant', 'payments', 'installments', 'statusHistories', 'shippingMethod']);
        return view(Theme::view('shop.done'), [
            'order' => $order,
            'invoice' => InvoiceService::data($order),
            'invoiceUrl' => InvoiceService::invoiceUrl($order),
            'downloads' => InvoiceService::downloadsFor($order),
            'balanceDue' => $order->balanceDue(),
            'paymentInstructions' => $order->payment_method
                ? PaymentMethodService::instructions($order->payment_method) : null,
        ]);
    }

    public function callback(Request $request, ZibalGateway $gateway)
    {
        $trackId = (string) $request->query('trackId', '');
        $success = (string) $request->query('success', '');
        if ($trackId === '' || $success !== '1') {
            return redirect()->route('cart.index')->with('error', 'پرداخت انجام نشد یا لغو شد.');
        }
        $payment = $gateway->verify($trackId);
        if (!$payment) {
            return redirect()->route('cart.index')->with('error', 'تأیید پرداخت ناموفق بود. اگر مبلغی کم شده، با پشتیبانی تماس بگیرید.');
        }
        $order = $payment->order;
        OrderService::markPaid($order, $payment);
        $order->refresh();
        session(['last_order_number' => $order->number]);
        $message = $order->isPaid()
            ? 'پرداخت با موفقیت انجام شد. کد پیگیری: '.($payment->ref_id ?? $trackId)
            : 'پرداخت جزئی ثبت شد؛ مانده سفارش '.\App\Support\Persian::price($order->balanceDue()).' است.';
        if (($order->purpose ?? 'shop') === 'course' && $order->purpose_id && $order->isPaid()) {
            $enrollment = \App\Models\CourseEnrollment::find($order->purpose_id);
            if ($enrollment && \Illuminate\Support\Facades\Route::has('courses.learn')) {
                return redirect()->route('courses.learn', $enrollment->access_token)
                    ->with('success', 'پرداخت انجام شد و دسترسی دوره فعال شد.');
            }
        }
        if (($order->purpose ?? 'shop') === 'table_order' && $order->purpose_id) {
            $tableOrder = \App\Models\TableOrder::withoutGlobalScopes()->find($order->purpose_id);
            if ($tableOrder && \Illuminate\Support\Facades\Route::has('restaurant.order.show')) {
                return redirect()->route('restaurant.order.show', $tableOrder->number)
                    ->with('success', $message);
            }
        }
        return redirect()->route('checkout.done', $order->number)->with('success', $message);
    }

    /**
     * Dynamic checkout validation from commerce_checkout_fields. Values may
     * be posted flat (customer_name=...) or nested (checkout_fields[...]).
     *
     * @return array{0:array,1:string} [field values, payment method]
     */
    private function validateCheckout(Request $request): array
    {
        $nested = (array) $request->input('checkout_fields', []);
        $input = array_merge($nested, $request->except(['checkout_fields', '_token']));
        $request->merge($input);

        $rules = [];
        $attributes = [];
        foreach (Commerce::checkoutFields() as $field) {
            $key = $field['key'];
            $attributes[$key] = $field['label'];
            $rule = [$field['required'] ? 'required' : 'nullable'];
            $rule[] = match ($field['type']) {
                'email' => 'email',
                'number' => 'numeric',
                'date' => 'date',
                'checkbox' => 'boolean',
                default => 'string',
            };
            if ($field['type'] === 'select' && $field['options'] !== []) {
                $rule[] = Rule::in(array_column($field['options'], 'value'));
            }
            if (in_array($field['type'], ['text','email','tel','textarea','select'], true)) {
                $rule[] = 'max:'.($key === 'address' || $field['type'] === 'textarea' ? 2000 : 255);
            }
            if ($key === 'customer_phone') $rule[] = 'max:30';
            $rules[$key] = $rule;
        }
        $rules['payment_method'] = ['nullable', Rule::in(PaymentMethodService::available())];
        $rules['shipping_method_id'] = ['nullable','integer'];
        $rules['receipt'] = ['nullable','file','mimes:jpg,jpeg,png,webp,pdf','max:5120'];
        $attributes['payment_method'] = 'روش پرداخت';
        $attributes['receipt'] = 'رسید پرداخت';

        $validated = $request->validate($rules, [], $attributes);

        $paymentMethod = $validated['payment_method'] ?? Commerce::defaultPaymentMethod();
        unset($validated['payment_method'], $validated['shipping_method_id'], $validated['receipt']);

        // Normalize checkboxes / numbers for storage.
        foreach (Commerce::checkoutFields() as $field) {
            $key = $field['key'];
            if (!array_key_exists($key, $validated)) continue;
            if ($field['type'] === 'checkbox') $validated[$key] = (bool) $validated[$key];
            if (is_string($validated[$key])) $validated[$key] = trim($validated[$key]);
            if ($validated[$key] === '') $validated[$key] = null;
        }
        return [$validated, $paymentMethod];
    }

    private function loginRedirect()
    {
        if (Route::has('account.login')) {
            return redirect()->guest(route('account.login'))
                ->with('error', 'برای تکمیل خرید ابتدا وارد حساب خود شوید.');
        }
        abort(403, 'برای تکمیل خرید ابتدا وارد حساب خود شوید.');
    }

    /**
     * Order access: the owner, the session that just placed it, or a valid
     * invoice token (?token=...).
     */
    public static function authorizeOrder(Request $request, string $number): Order
    {
        $order = Order::where('number', $number)->firstOrFail();
        $allowed = ($order->user_id !== null && auth()->id() === $order->user_id)
            || session('last_order_number') === $number
            || $order->hasValidInvoiceToken($request->query('token') ?? $request->input('token'));
        abort_unless($allowed, 403);
        return $order;
    }
}
