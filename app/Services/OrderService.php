<?php
namespace App\Services;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Notifications\OrderPaidNotification;
use App\Support\Cart;
use App\Support\Commerce;
use App\Support\CurrentSite;
use App\Services\Commerce\GiftCardService;
use App\Services\Commerce\InvoiceNumberService;
use App\Services\Commerce\LoyaltyService;
use App\Services\Commerce\WalletService;
use App\Support\Modules;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
/**
 * Order lifecycle.
 *
 * Stock / coupon policy (documented, applied exactly once per order via
 * orders.fulfillment_applied_at):
 *  - Stock is decremented and the coupon consumed only when money is
 *    confirmed (gateway verified, offline receipt approved, deposit or
 *    first installment paid) OR when a COD order is accepted at checkout.
 *  - Pending gateway/offline orders reserve nothing; if they never pay,
 *    nothing has to be rolled back.
 *  - Cancelling/refunding through transition() restocks and reverses the
 *    coupon usage. Editing status directly in the panel bypasses this.
 *
 * paid_amount is the sum of confirmed payments; paid_at is stamped only
 * when the order is fully paid. Hooks: order.created, order.paid (full),
 * order.partially_paid, order.payment_recorded, order.status_changed.
 *
 * V6 edges: order creation is idempotent by key; stock is re-checked
 * under row locks at creation and again (conditionally, never below
 * zero) when payment is confirmed, with shortages flagged for the
 * reconciliation report instead of silently overselling; wallet / gift
 * card / loyalty split payments are wired into checkout; cancel/refund
 * reverses stock, coupon, wallet, gift card and loyalty exactly once;
 * invoice numbers are sequential; course/table orders (purpose) are
 * activated only when their payment is confirmed.
 */
class OrderService
{
    /**
     * Create an order from the current cart. Totals are recomputed from the
     * cart server-side; $data carries the validated checkout fields.
     *
     * @param array $data validated checkout values (core + custom fields)
     */
    /**
     * @param array $split optional split payment: ['use_wallet'=>bool,
     *        'gift_card_code'=>?string, 'loyalty_points'=>int]
     */
    public static function createFromCart(
        array $data,
        string $paymentMethod,
        ?UploadedFile $receipt = null,
        ?User $user = null,
        ?string $idempotencyKey = null,
        array $split = [],
    ): Order {
        if ($idempotencyKey && Schema::hasColumn('orders', 'idempotency_key')) {
            $existing = Order::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) return $existing; // double submit / retry: same order
        }
        $lines = Cart::lines();
        if ($lines->isEmpty()) throw new RuntimeException('سبد خرید خالی است.');
        if (!PaymentMethodService::isAvailable($paymentMethod)) {
            throw new RuntimeException('روش پرداخت انتخاب‌شده فعال نیست.');
        }
        foreach ($lines as $line) {
            if (!$line['product']->inStock($line['quantity'], $line['variant'])) {
                throw new RuntimeException('موجودی «'.$line['product']->title.'» کافی نیست.');
            }
        }

        $subtotal = Cart::subtotal();
        $discount = Cart::discount();
        $shipping = Cart::shippingCost($data['city'] ?? Cart::city());
        $tax = Cart::tax();
        $total = max(0, $subtotal - $discount
            + (Commerce::taxIncluded() ? 0 : $tax) + $shipping);
        $coupon = Cart::coupon();
        if ($coupon && !$coupon->isUsableFor(
            $subtotal,
            $user ?? auth()->user(),
            $data['customer_email'] ?? Cart::contact()['email'] ?? null,
            $data['customer_phone'] ?? Cart::contact()['phone'] ?? null,
        )) {
            $coupon = null;
        }
        $shippingMethod = Cart::shippingMethod($data['city'] ?? Cart::city());

        $labels = [];
        foreach (Commerce::checkoutFields() as $field) $labels[$field['key']] = $field['label'];
        $checkoutFields = array_merge($data, ['_labels' => $labels]);

        $splitPaid = 0;
        $order = DB::transaction(function () use (
            $data, $paymentMethod, $user, $lines, $subtotal, $discount,
            $shipping, $tax, $total, $coupon, $shippingMethod, $checkoutFields,
            $idempotencyKey, $split, &$splitPaid
        ): Order {
            // Re-check stock under row locks (sorted ids = no deadlocks).
            // Pending gateway orders still reserve nothing, but a COD or
            // split-paid order decrements inside this same transaction, so
            // two competing checkouts cannot both take the last unit.
            self::lockAndAssertStock($lines);
            $order = Order::create([
                'user_id' => $user?->id ?? auth()->id(),
                'site_id' => CurrentSite::id(),
                'number' => self::generateNumber(),
                'status' => 'pending',
                'customer_name' => $data['customer_name'] ?? $user?->name ?? auth()->user()?->name ?? 'مشتری',
                'customer_email' => $data['customer_email'] ?? $user?->email ?? auth()->user()?->email,
                'customer_phone' => $data['customer_phone'] ?? $user?->phone ?? auth()->user()?->phone,
                'company' => $data['company'] ?? null,
                'economic_code' => $data['economic_code'] ?? null,
                'city' => $data['city'] ?? Cart::city(),
                'postal_code' => $data['postal_code'] ?? null,
                'address' => $data['address'] ?? null,
                'note' => $data['note'] ?? null,
                'checkout_fields' => $checkoutFields,
                'subtotal' => $subtotal,
                'discount_total' => $discount,
                'shipping_total' => $shipping,
                'tax_total' => $tax,
                'total' => $total,
                'coupon_code' => $coupon?->code,
                'shipping_method_id' => $shippingMethod?->id,
                'payment_method' => $paymentMethod,
                'paid_amount' => 0,
                'deposit_amount' => $paymentMethod === 'deposit'
                    ? PaymentMethodService::depositAmount($total) : 0,
            ] + (Schema::hasColumn('orders', 'idempotency_key')
                ? ['idempotency_key' => $idempotencyKey ?: null, 'purpose' => 'shop']
                : []));

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'variant_id' => $line['variant']?->id,
                    'title' => $line['product']->title,
                    'price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'total' => $line['total'],
                    // V8 snapshot: dynamic-pricing base/adjustment/rule and
                    // unit cost, frozen at checkout (guarded pre-migration).
                ] + (Schema::hasColumn('order_items', 'base_price') ? [
                    'base_price' => $line['base_price'] ?? $line['unit_price'],
                    'dynamic_adjustment' => $line['dynamic_adjustment'] ?? 0,
                    'dynamic_price_rule_id' => $line['dynamic_rule_id'] ?? null,
                    'dynamic_rule_name' => $line['dynamic_rule_name'] ?? null,
                    'unit_cost' => $line['variant']?->cost_price
                        ?? $line['product']->average_cost
                        ?? $line['product']->cost_price,
                ] : []) + [
                    'product_type' => $line['product_type'],
                    'meta' => array_filter([
                        'variant_label' => $line['variant']?->label(),
                        'variant_sku' => $line['variant']?->sku,
                        'sku' => $line['product']->sku,
                        'weight' => $line['weight'],
                        'duration_days' => $line['product']->duration_days,
                    ], fn ($value) => $value !== null && $value !== ''),
                ]);
            }

            if ($paymentMethod === 'installments' && Schema::hasTable('installments')) {
                foreach (PaymentMethodService::installmentSchedule($total) as $installment) {
                    $order->installments()->create([
                        'sequence' => $installment['sequence'],
                        'amount' => $installment['amount'],
                        'paid_amount' => 0,
                        'due_date' => $installment['due_date'],
                        'status' => 'pending',
                    ]);
                }
            }

            // Wallet / gift-card / loyalty split: debited atomically with
            // per-order references and recorded as confirmed payments, so
            // balanceDue() and refunds see exactly what was taken.
            $splitPaid = self::applySplitPayments($order, $split, $user ?? auth()->user());

            if ($paymentMethod === 'cod' && $splitPaid < $total) {
                // COD is accepted at checkout: reserve stock + coupon now,
                // the remainder is collected on delivery.
                $order->payments()->create([
                    'site_id' => $order->site_id,
                    'gateway' => 'cod',
                    'amount' => $total - $splitPaid,
                    'status' => 'pending',
                    'payload' => ['method' => 'cod'],
                ]);
                self::applyFulfillment($order);
                InvoiceNumberService::assign($order);
                $order->update(['status' => 'processing']);
                $order->recordStatusHistory('pending', 'processing', 'سفارش پرداخت در محل پذیرفته شد');
            }

            return $order->fresh(['items', 'installments']);
        });

        if ($splitPaid > 0) {
            $lastSplit = $order->payments()->confirmed()->latest('id')->first();
            if ($lastSplit) $order = self::recordConfirmedPayment($order, $lastSplit);
        }

        if ($receipt && PaymentMethodService::acceptsReceipt($paymentMethod)) {
            self::attachOfflineReceipt($order, $receipt, max(0, min(
                $order->balanceDue(),
                PaymentMethodService::payableNow($total, $paymentMethod) - $splitPaid
            )));
            $order->refresh();
        }

        Modules::hook('order.created', $order);
        try { \App\Services\WebhookDispatcher::dispatch('order.created', ['order_number'=>$order->number,'total'=>(int)$order->total,'status'=>$order->status], $order->site_id); } catch (Throwable) {}
        self::captureLead($order);
        AbandonedCartService::markRecovered($order);

        return $order;
    }

    /** Lock product/variant rows for cart lines and assert stock. Caller is in a transaction. */
    private static function lockAndAssertStock($lines): void
    {
        $productIds = $lines->map(fn ($l) => $l['product']->id)->unique()->sort()->values()->all();
        $variantIds = $lines->map(fn ($l) => $l['variant']?->id)->filter()->unique()->sort()->values()->all();
        $products = Product::withoutGlobalScopes()->whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');
        $variants = $variantIds
            ? ProductVariant::whereIn('id', $variantIds)->lockForUpdate()->get()->keyBy('id')
            : collect();
        foreach ($lines as $line) {
            $variant = $line['variant'] ? $variants->get($line['variant']->id) : null;
            $product = $products->get($line['product']->id);
            $ok = $variant
                ? (!$variant->manage_stock || (int) $variant->stock >= $line['quantity'])
                : ($product && (!$product->manage_stock || (int) $product->stock >= $line['quantity']));
            if (!$ok) {
                throw new RuntimeException('موجودی «'.$line['product']->title.'» کافی نیست؛ سبد را بررسی کنید.');
            }
        }
    }

    /**
     * Debit wallet / gift card / loyalty for an order (inside the order
     * transaction). Returns the Toman sum taken. Throws with a customer
     * message on an invalid gift card or insufficient balance/points.
     */
    private static function applySplitPayments(Order $order, array $split, ?User $user): int
    {
        $remaining = (int) $order->total;
        $paid = 0;
        $updates = [];

        $points = max(0, (int) ($split['loyalty_points'] ?? 0));
        if ($points > 0 && $remaining > 0) {
            if (!$user) throw new RuntimeException('برای استفاده از امتیاز وفاداری وارد حساب خود شوید.');
            $discount = LoyaltyService::discountFor($points, (int) $order->subtotal ?: (int) $order->total);
            $discount = min($discount, $remaining);
            if ($discount > 0) {
                $usedPoints = min($points, LoyaltyService::pointsForDiscount($discount));
                try {
                    LoyaltyService::redeem($user, $usedPoints, 'order:'.$order->id.':loyalty-redeem',
                        'خرج امتیاز در سفارش '.$order->number, $order);
                } catch (\DomainException $e) {
                    throw new RuntimeException($e->getMessage());
                }
                $order->payments()->create([
                    'site_id' => $order->site_id, 'gateway' => 'loyalty', 'amount' => $discount,
                    'status' => 'paid', 'payload' => ['method' => 'loyalty', 'points' => $usedPoints],
                ]);
                $updates['loyalty_points_used'] = $usedPoints;
                $updates['loyalty_discount_amount'] = $discount;
                $paid += $discount; $remaining -= $discount;
            }
        }

        $giftCode = trim((string) ($split['gift_card_code'] ?? ''));
        if ($giftCode !== '' && $remaining > 0) {
            try {
                $redemption = GiftCardService::redeem($giftCode, $remaining,
                    'order:'.$order->id.':gift-card', $order, $user);
            } catch (\DomainException $e) {
                throw new RuntimeException($e->getMessage());
            }
            $amount = (int) $redemption->amount;
            $order->payments()->create([
                'site_id' => $order->site_id, 'gateway' => 'gift_card', 'amount' => $amount,
                'status' => 'paid', 'payload' => ['method' => 'gift_card'],
            ]);
            $updates['gift_card_amount'] = $amount;
            $updates['gift_card_code'] = \App\Models\GiftCard::normalizeCode($giftCode);
            $paid += $amount; $remaining -= $amount;
        }

        if (!empty($split['use_wallet']) && $remaining > 0) {
            if (!$user) throw new RuntimeException('برای استفاده از کیف پول وارد حساب خود شوید.');
            $amount = WalletService::coverable($user, $remaining);
            if ($amount > 0) {
                WalletService::debit($user, $amount, 'order:'.$order->id.':wallet',
                    'پرداخت از کیف پول برای سفارش '.$order->number, $order);
                $order->payments()->create([
                    'site_id' => $order->site_id, 'gateway' => 'wallet', 'amount' => $amount,
                    'status' => 'paid', 'payload' => ['method' => 'wallet'],
                ]);
                $updates['wallet_amount'] = $amount;
                $paid += $amount; $remaining -= $amount;
            }
        }

        if ($updates) $order->forceFill($updates)->saveQuietly();
        return $paid;
    }

    /**
     * Create (or reuse the open) order that pays for a course enrollment
     * or a restaurant table order through the normal gateway/offline flow.
     * Activation happens in recordConfirmedPayment() once fully paid.
     */
    public static function createPurposeOrder(
        string $purpose,
        int $purposeId,
        int $total,
        string $title,
        array $customer,
        string $paymentMethod = 'zibal',
        ?User $user = null,
        ?int $siteId = null,
    ): Order {
        if (Schema::hasColumn('orders', 'purpose')) {
            $open = Order::where('purpose', $purpose)->where('purpose_id', $purposeId)
                ->whereNotIn('status', ['cancelled', 'refunded'])->latest('id')->first();
            if ($open && (int) $open->total === $total) return $open;
            if ($open) self::cancelAndRefund($open, null, 'جایگزینی سفارش پرداخت');
        }
        return DB::transaction(function () use ($purpose, $purposeId, $total, $title, $customer, $paymentMethod, $user, $siteId): Order {
            $order = Order::create([
                'user_id' => $user?->id ?? auth()->id(),
                'site_id' => $siteId ?? CurrentSite::id(),
                'number' => self::generateNumber(),
                'status' => 'pending',
                'customer_name' => $customer['name'] ?? $user?->name ?? 'مشتری',
                'customer_email' => $customer['email'] ?? $user?->email,
                'customer_phone' => $customer['phone'] ?? $user?->phone,
                'checkout_fields' => ['_purpose' => $purpose, '_purpose_id' => $purposeId, '_title' => $title],
                'subtotal' => $total, 'discount_total' => 0, 'shipping_total' => 0,
                'tax_total' => 0, 'total' => $total,
                'payment_method' => $paymentMethod, 'paid_amount' => 0, 'deposit_amount' => 0,
            ] + (Schema::hasColumn('orders', 'purpose')
                ? ['purpose' => $purpose, 'purpose_id' => $purposeId] : []));
            $order->items()->create([
                'product_id' => null, 'variant_id' => null, 'title' => $title,
                'price' => $total, 'quantity' => 1, 'total' => $total,
                'product_type' => $purpose === 'course' ? 'course' : 'service',
                'meta' => ['purpose' => $purpose, 'purpose_id' => $purposeId],
            ]);
            return $order->fresh('items');
        });
    }

    /** Titles of order items whose managed stock no longer covers the order. */
    public static function stockShortages(Order $order): array
    {
        if ($order->fulfillment_applied_at !== null) return [];
        $short = [];
        foreach ($order->items()->with(['product', 'variant'])->get() as $item) {
            if ($item->variant && $item->variant->manage_stock && (int) $item->variant->stock < $item->quantity) {
                $short[] = $item->title;
            } elseif (!$item->variant && $item->product && $item->product->manage_stock
                && (int) $item->product->stock < $item->quantity) {
                $short[] = $item->title;
            }
        }
        return $short;
    }

    /** Activate a course enrollment / table order after confirmed payment. */
    public static function syncPurposePayment(Order $order): void
    {
        $purpose = $order->purpose ?? (((array) $order->checkout_fields)['_purpose'] ?? 'shop');
        $purposeId = $order->purpose_id ?? (((array) $order->checkout_fields)['_purpose_id'] ?? null);
        if (!$purposeId) return;
        try {
            if ($purpose === 'course' && Schema::hasTable('course_enrollments')) {
                $enrollment = \App\Models\CourseEnrollment::find($purposeId);
                if ($enrollment && $order->isPaid() && !$enrollment->isActive()) {
                    $enrollment->forceFill(array_filter([
                        'status' => Schema::hasColumn('course_enrollments', 'status') ? 'active' : null,
                        'source' => Schema::hasColumn('course_enrollments', 'source')
                            ? ($order->payment_method === 'offline' ? 'offline' : 'paid') : null,
                        'order_id' => Schema::hasColumn('course_enrollments', 'order_id') ? $order->id : null,
                        'paid_at' => Schema::hasColumn('course_enrollments', 'paid_at') ? now() : null,
                    ], fn ($v) => $v !== null))->saveQuietly();
                }
            } elseif ($purpose === 'table_order' && Schema::hasTable('table_orders')) {
                $tableOrder = \App\Models\TableOrder::withoutGlobalScopes()->find($purposeId);
                if ($tableOrder && Schema::hasColumn('table_orders', 'payment_status')) {
                    $tableOrder->forceFill([
                        'payment_status' => $order->isPaid() ? 'paid'
                            : ((int) $order->paid_amount > 0 ? 'pending_review' : $tableOrder->payment_status),
                        'paid_amount' => min((int) $tableOrder->total, (int) $order->paid_amount),
                        'order_id' => $order->id,
                        'payment_method' => $order->payment_method,
                    ])->saveQuietly();
                }
            }
        } catch (Throwable) {
            // Purpose sync must never undo a verified payment; the
            // reconciliation scan flags the mismatch for the admin.
        }
    }

    /**
     * Cancel an order and refund everything exactly once: restock, coupon,
     * wallet credit, gift-card balance, loyalty restore + earned clawback,
     * and a refund ledger row for gateway/offline money. Gateway money
     * itself is returned by the bank/merchant panel (Zibal has no refund
     * call wired here), so that part is flagged for manual action — or
     * credited to the customer's wallet when $refundToWallet is chosen.
     * Repeating the call is a no-op.
     */
    public static function cancelAndRefund(
        Order $order,
        ?User $actor = null,
        ?string $reason = null,
        bool $refundToWallet = false,
    ): Order {
        $result = DB::transaction(function () use ($order, $actor, $reason, $refundToWallet): Order {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (in_array($locked->status, ['cancelled', 'refunded'], true)
                && !empty($locked->cancelled_at)
                && (int) ($locked->refund_amount ?? 0) >= (int) $locked->paid_amount) {
                return $locked; // already reversed
            }
            $confirmed = $locked->payments()->confirmed()->lockForUpdate()->get();
            $confirmedSum = (int) $confirmed->sum('amount');
            $from = $locked->status;

            self::reverseFulfillment($locked);

            // Split payments go back to their own ledgers.
            if ((int) ($locked->wallet_amount ?? 0) > 0 && $locked->user_id) {
                $user = User::find($locked->user_id);
                if ($user && WalletService::available()) {
                    WalletService::credit($user, (int) $locked->wallet_amount,
                        'order:'.$locked->id.':wallet-refund',
                        'بازگشت کیف پول سفارش '.$locked->number, $locked);
                }
            }
            GiftCardService::refundForOrder($locked);
            LoyaltyService::restoreRedeemedForOrder($locked);
            LoyaltyService::refundForOrder($locked);

            // Gateway / offline / manual money.
            $external = (int) $confirmed->whereNotIn('gateway', ['wallet', 'gift_card', 'loyalty'])->sum('amount');
            if ($external > 0) {
                $toWallet = $refundToWallet && $locked->user_id && WalletService::available();
                if ($toWallet) {
                    WalletService::credit(User::findOrFail($locked->user_id), $external,
                        'order:'.$locked->id.':refund-to-wallet',
                        'بازپرداخت سفارش '.$locked->number.' به کیف پول', $locked);
                }
                $refundValues = [
                        'site_id' => $locked->site_id, 'gateway' => 'refund',
                        'amount' => $external, 'status' => 'refunded',
                        'payload' => [
                            'method' => 'refund', 'reason' => $reason,
                            'refunded_to_wallet' => $toWallet,
                            'gateway_refund_pending' => !$toWallet
                                && $confirmed->contains(fn ($pay) => $pay->gateway === 'zibal'),
                        ],
                    ];
                if (Schema::hasColumn('payments', 'idempotency_key')) {
                    $locked->payments()->firstOrCreate(
                        ['idempotency_key' => 'order:'.$locked->id.':refund'], $refundValues);
                } elseif (!$locked->payments()->where('gateway', 'refund')->exists()) {
                    $locked->payments()->create($refundValues);
                }
            }
            foreach ($confirmed as $payment) {
                if (Schema::hasColumn('payments', 'refunded_at') && empty($payment->refunded_at)) {
                    $payment->forceFill(['refunded_at' => now()])->saveQuietly();
                }
            }

            $status = $confirmedSum > 0 ? 'refunded' : 'cancelled';
            $updates = ['status' => $status];
            if (Schema::hasColumn('orders', 'refund_amount')) $updates['refund_amount'] = $confirmedSum;
            if (Schema::hasColumn('orders', 'refunded_at') && $confirmedSum > 0) $updates['refunded_at'] = now();
            if (Schema::hasColumn('orders', 'cancelled_at')) $updates['cancelled_at'] = now();
            $locked->update($updates);
            $locked->recordStatusHistory($from, $status, $reason ?: 'لغو و بازپرداخت سفارش', $actor?->id ?? auth()->id());

            // Purpose side effects.
            $purpose = $locked->purpose ?? null;
            if ($purpose === 'course' && $locked->purpose_id && Schema::hasTable('course_enrollments')) {
                \App\Models\CourseEnrollment::whereKey($locked->purpose_id)
                    ->where('order_id', $locked->id)
                    ->update(['status' => 'cancelled']);
            }
            if ($purpose === 'table_order' && $locked->purpose_id && Schema::hasTable('table_orders')) {
                \App\Models\TableOrder::withoutGlobalScopes()->whereKey($locked->purpose_id)
                    ->update(['payment_status' => $confirmedSum > 0 ? 'refunded' : 'unpaid', 'paid_amount' => 0]);
            }
            return $locked->fresh();
        });
        $order->refresh();
        // V7/V8 marketplace: reverse vendor accruals on cancel/refund
        // (settled part becomes clawback debt, see VendorService).
        try { \App\Services\Commerce\VendorService::reverseForOrder($result); } catch (Throwable) {}
        try { \App\Services\Accounting\LedgerService::recordRefund($result); } catch (Throwable) {}
        Modules::hook('order.status_changed', $result);
        return $result;
    }

    public static function generateNumber(): string
    {
        do {
            $number = 'ARM-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (Order::where('number', $number)->exists());
        return $number;
    }

    /**
     * Store an offline receipt on the private disk and open a
     * pending_review payment. The stored name is random; the extension
     * comes from the sniffed mime type, never the client filename.
     */
    public static function attachOfflineReceipt(Order $order, UploadedFile $receipt, ?int $amount = null): Payment
    {
        $extensions = [
            'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
            'application/pdf' => 'pdf',
        ];
        $extension = $extensions[$receipt->getMimeType()] ?? null;
        if ($extension === null) {
            throw new RuntimeException('فرمت رسید معتبر نیست؛ تصویر یا PDF ارسال کنید.');
        }
        $path = $receipt->storeAs(
            'payment-receipts/'.$order->id,
            Str::random(40).'.'.$extension,
            'local'
        );
        $payment = $order->payments()->create([
            'site_id' => $order->site_id,
            'gateway' => 'offline',
            'amount' => $amount ?? $order->balanceDue(),
            'status' => 'pending_review',
            'receipt_path' => $path,
            'payload' => ['method' => $order->payment_method ?: 'offline'],
        ]);
        if (!$order->isPaid() && $order->status === 'pending') {
            self::transition($order, 'awaiting_review', 'رسید پرداخت آفلاین دریافت شد');
        }
        return $payment;
    }

    /** Admin approves an offline receipt: money is now confirmed. */
    public static function confirmOfflinePayment(Payment $payment, ?User $reviewer = null): Order
    {
        $payment = DB::transaction(function () use ($payment, $reviewer): Payment {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'pending_review') {
                $locked->update([
                    'status' => 'paid',
                    'verified_at' => Schema::hasColumn('payments', 'verified_at') ? now() : null,
                    'payload' => array_merge((array) $locked->payload, [
                        'reviewed_by' => $reviewer?->id ?? auth()->id(),
                        'reviewed_at' => now()->toDateTimeString(),
                    ]),
                ]);
            }
            return $locked->fresh();
        });
        return self::recordConfirmedPayment($payment->order, $payment);
    }

    public static function rejectOfflinePayment(Payment $payment, ?string $note = null, ?User $reviewer = null): Order
    {
        if ($payment->status !== 'pending_review') return $payment->order;
        $payment->update([
            'status' => 'rejected',
            'payload' => array_merge((array) $payment->payload, [
                'reviewed_by' => $reviewer?->id ?? auth()->id(),
                'reviewed_at' => now()->toDateTimeString(),
                'reject_note' => $note,
            ]),
        ]);
        $order = $payment->order;
        if ($order->status === 'awaiting_review') {
            self::transition($order, $order->isPartiallyPaid() ? 'partially_paid' : 'pending', $note ?: 'رسید پرداخت رد شد');
        }
        return $order->fresh();
    }

    /**
     * Record a confirmed payment and advance the order. Idempotent per
     * payment: replays (gateway callback retries) change nothing.
     */
    public static function recordConfirmedPayment(Order $order, Payment $payment): Order
    {
        $becameFullyPaid = false;
        $becamePartiallyPaid = false;

        DB::transaction(function () use ($order, $payment, &$becameFullyPaid, &$becamePartiallyPaid): void {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $wasFullyPaid = $locked->isPaid();
            $wasPartiallyPaid = $locked->isPartiallyPaid();

            // paid_amount is always the sum of confirmed payments, so a
            // replayed callback recomputes the same number.
            $paidAmount = (int) $locked->payments()->confirmed()->sum('amount');
            if ($locked->paid_at !== null && $paidAmount === 0) {
                $paidAmount = (int) $locked->total; // legacy v3 paid row
            }
            $paidAmount = min($paidAmount, max((int) $locked->total, $paidAmount));
            $fullyPaid = (int) $locked->total <= 0 || $paidAmount >= (int) $locked->total;

            $updates = ['paid_amount' => $paidAmount];
            if ($fullyPaid && $locked->paid_at === null) {
                $updates['paid_at'] = now();
                if (in_array($locked->status, ['pending','awaiting_review','partially_paid'], true)) {
                    $updates['status'] = 'paid';
                }
            } elseif (!$fullyPaid && $paidAmount > 0
                && in_array($locked->status, ['pending','awaiting_review'], true)) {
                $updates['status'] = 'partially_paid';
            }
            $fromStatus = $locked->status;
            if (in_array($fromStatus, ['cancelled', 'refunded'], true)) {
                // Money arrived after cancellation: keep the ledger sum
                // honest, never resurrect the order; reconciliation flags it.
                unset($updates['status'], $updates['paid_at']);
            }
            $locked->update($updates);
            if (($updates['status'] ?? $fromStatus) !== $fromStatus) {
                $locked->recordStatusHistory($fromStatus, $updates['status'], 'ثبت پرداخت تأییدشده');
            }

            if ($paidAmount > 0 || $fullyPaid) {
                self::applyFulfillment($locked);
            }
            self::allocateToInstallments($locked, $payment);

            $becameFullyPaid = $fullyPaid && !$wasFullyPaid;
            $becamePartiallyPaid = !$fullyPaid && $paidAmount > 0 && !$wasPartiallyPaid;
            $order->refresh();
        });

        Modules::hook('order.payment_recorded', $order);
        if ($becamePartiallyPaid) Modules::hook('order.partially_paid', $order);
        self::syncPurposePayment($order);
        if ($becameFullyPaid) {
            InvoiceNumberService::assign($order);
            try { LoyaltyService::earnForOrder($order); } catch (Throwable) {}
            // V7 marketplace: accrue vendor commissions (module-gated, idempotent).
            try { \App\Services\Commerce\VendorService::accrueForOrder($order); } catch (Throwable) {}
            // V8 accounting: balanced sale entry, idempotent by reference.
            try { \App\Services\Accounting\LedgerService::recordSale($order); } catch (Throwable) {}
            Modules::hook('order.paid', $order);
            try { \App\Services\WebhookDispatcher::dispatch('order.paid', ['order_number'=>$order->number,'total'=>(int)$order->total,'paid_amount'=>(int)$order->paid_amount], $order->site_id); } catch (Throwable) {}
            try { \App\Services\AutomationRunner::dispatch('order.paid', $order, $order->site_id); } catch (Throwable) {}
            self::notifyPaid($order);
        }
        return $order;
    }

    /**
     * Mark an order paid (legacy entry point).
     *
     * With a $payment, that payment's amount is recorded — a deposit or
     * installment payment therefore leaves the order partially_paid instead
     * of falsely stamping it paid. Without a payment (admin action, zero
     * total order) the remaining balance is recorded as a manual payment.
     * Exactly-once: stock/coupon/notification fire on first full payment.
     */
    public static function markPaid(Order $order, ?Payment $payment = null): Order
    {
        if ($payment) {
            if (!$payment->isConfirmed()) {
                $payment->update(['status' => 'paid']);
            }
            return self::recordConfirmedPayment($order, $payment);
        }
        if ($order->isPaid()) return $order;

        $balance = $order->balanceDue();
        $manualValues = [
                'site_id' => $order->site_id,
                'gateway' => 'manual',
                'amount' => $balance,
                'status' => 'paid',
                'payload' => ['method' => $order->payment_method ?: 'manual', 'marked_by' => auth()->id()],
            ];
        $manual = Schema::hasColumn('payments', 'idempotency_key')
            ? $order->payments()->firstOrCreate(
                ['idempotency_key' => 'order:'.$order->id.':manual:'.$balance], $manualValues)
            : $order->payments()->create($manualValues);
        return self::recordConfirmedPayment($order, $manual);
    }

    /**
     * Apply confirmed money to the earliest unpaid installments.
     * Allocation is derived from total confirmed payments, so replays are
     * naturally idempotent.
     */
    public static function allocateToInstallments(Order $order, ?Payment $payment = null): void
    {
        if (!Schema::hasTable('installments')) return;
        $installments = $order->installments()->orderBy('sequence')->get();
        if ($installments->isEmpty()) return;

        $remaining = (int) $order->paid_amount;
        foreach ($installments as $installment) {
            if ($installment->status === 'cancelled') continue;
            $allocated = max(0, min((int) $installment->amount, $remaining));
            $remaining -= $allocated;
            $status = $allocated >= (int) $installment->amount
                ? 'paid'
                : ($allocated > 0 ? 'partial' : 'pending');
            $installment->update([
                'paid_amount' => $allocated,
                'status' => $status,
                'paid_at' => $status === 'paid' ? ($installment->paid_at ?? now()) : null,
                'payment_id' => $status === 'paid' && $payment ? $payment->id : $installment->payment_id,
            ]);
        }
    }

    /**
     * Decrement stock (product + variant) and consume the coupon, once.
     * Caller must hold the order row lock or be inside order creation.
     */
    public static function applyFulfillment(Order $order): void
    {
        if ($order->fulfillment_applied_at !== null) return;
        // Legacy orders paid before v4 already had stock applied by v3.
        if ($order->paid_at !== null && (int) $order->paid_amount === 0
            && $order->created_at !== null
            && Schema::hasColumn('orders', 'fulfillment_applied_at')
            && $order->getOriginal('fulfillment_applied_at') === null
            && $order->wasRecentlyCreated === false
            && $order->payments()->confirmed()->doesntExist()) {
            $order->update(['fulfillment_applied_at' => $order->paid_at]);
            return;
        }

        // Conditional decrement under row locks: stock can never go
        // negative and the first confirmed payment wins the last unit.
        // A shortage (money already taken) is flagged on the order for
        // the reconciliation report instead of overselling silently.
        $items = $order->items()->with(['product', 'variant'])->get();
        $variantIds = $items->pluck('variant_id')->filter()->unique()->sort()->values()->all();
        $productIds = $items->pluck('product_id')->filter()->unique()->sort()->values()->all();
        if ($variantIds) ProductVariant::whereIn('id', $variantIds)->lockForUpdate()->get();
        if ($productIds) Product::withoutGlobalScopes()->whereIn('id', $productIds)->lockForUpdate()->get();
        $shortage = [];
        foreach ($items as $item) {
            if ($item->variant && $item->variant->manage_stock) {
                $done = ProductVariant::whereKey($item->variant_id)
                    ->where('stock', '>=', $item->quantity)->decrement('stock', $item->quantity);
                if (!$done) $shortage[] = ['item_id' => $item->id, 'title' => $item->title, 'quantity' => (int) $item->quantity];
            } elseif ($item->product && $item->product->manage_stock) {
                $done = Product::withoutGlobalScopes()->whereKey($item->product_id)
                    ->where('stock', '>=', $item->quantity)->decrement('stock', $item->quantity);
                if (!$done) $shortage[] = ['item_id' => $item->id, 'title' => $item->title, 'quantity' => (int) $item->quantity];
            }
        }
        if ($shortage) {
            $fields = (array) $order->checkout_fields;
            $fields['_stock_shortage'] = $shortage;
            $order->forceFill(['checkout_fields' => $fields])->saveQuietly();
        }
        if ($order->coupon_code) {
            $coupon = Coupon::withoutGlobalScope('site')
                ->where('code', $order->coupon_code)
                ->when($order->site_id, fn ($q) => $q->where(fn ($w) => $w->where('site_id', $order->site_id)->orWhereNull('site_id')))
                ->first();
            $coupon?->recordUsage($order);
        }
        $order->update(['fulfillment_applied_at' => now()]);
    }

    /** Reverse applyFulfillment (cancel/refund before delivery). */
    public static function reverseFulfillment(Order $order): void
    {
        if ($order->fulfillment_applied_at === null) return;
        // Items that were short at payment time were never decremented.
        $shortItemIds = collect((array) (((array) $order->checkout_fields)['_stock_shortage'] ?? []))
            ->pluck('item_id')->map(fn ($id) => (int) $id)->all();
        foreach ($order->items()->with(['product', 'variant'])->get() as $item) {
            if (in_array((int) $item->id, $shortItemIds, true)) continue;
            if ($item->variant && $item->variant->manage_stock) {
                ProductVariant::whereKey($item->variant_id)
                    ->increment('stock', $item->quantity);
            } elseif ($item->product && $item->product->manage_stock) {
                Product::whereKey($item->product_id)
                    ->increment('stock', $item->quantity);
            }
        }
        if ($order->coupon_code) {
            Coupon::withoutGlobalScope('site')
                ->where('code', $order->coupon_code)->first()
                ?->reverseUsage($order);
        }
        $fields = (array) $order->checkout_fields;
        unset($fields['_stock_shortage']);
        $order->forceFill(['fulfillment_applied_at' => null, 'checkout_fields' => $fields])->saveQuietly();
    }

    /**
     * Change order status with history + side effects. Transitioning to
     * 'paid' records the remaining balance; cancelled/refunded restock.
     */
    public static function transition(
        Order $order,
        string $status,
        ?string $note = null,
        ?User $actor = null,
    ): Order {
        // V7 guard: known statuses move only along the allowed map;
        // custom statuses pass through (see StatusTransitionService).
        StatusTransitionService::assertAllowed('order', $order->status, $status);
        if ($status === 'paid' && !$order->isPaid()) {
            $order = self::markPaid($order);
            if ($order->status !== 'paid') {
                $from = $order->status;
                $order->update(['status' => 'paid']);
                $order->recordStatusHistory($from, 'paid', $note, $actor?->id ?? auth()->id());
            }
            Modules::hook('order.status_changed', $order);
            return $order->fresh();
        }

        if (in_array($status, ['cancelled', 'refunded'], true)) {
            return self::cancelAndRefund($order, $actor, $note);
        }
        $from = $order->status;
        if ($from === $status) return $order;
        DB::transaction(function () use ($order, $status, $note, $actor): void {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status; // re-read under lock (race-safe history)
            if ($from === $status) return;
            $locked->update(['status' => $status]);
            $locked->recordStatusHistory($from, $status, $note, $actor?->id ?? auth()->id());
            $order->refresh();
        });
        Modules::hook('order.status_changed', $order);
        return $order;
    }

    private static function notifyPaid(Order $order): void
    {
        try {
            $recipients = array_filter([
                $order->customer_email,
                \App\Models\Setting::get('order_notification_email'),
            ]);
            foreach (array_unique($recipients) as $email) {
                Notification::route('mail', $email)->notify(new OrderPaidNotification($order));
            }
        } catch (Throwable) {
            // Mail problems must not undo a verified payment.
        }
    }

    /**
     * Optional CRM lead capture. Only runs when the Lead model exists and
     * has the columns we fill; never breaks checkout.
     */
    public static function captureLead(Order $order): void
    {
        try {
            if (!class_exists(\App\Models\Lead::class) || !Schema::hasTable('leads')) return;
            $values = [
                'site_id' => $order->site_id,
                'source' => 'order',
                'type' => 'customer',
                'status' => 'new',
                'name' => $order->customer_name,
                'email' => $order->customer_email,
                'phone' => $order->customer_phone,
                'company' => $order->company,
                'subject' => 'سفارش '.$order->number,
                'message' => 'سفارش '.$order->number.' با مبلغ '.$order->total.' تومان ثبت شد.',
                'source_type' => Order::class,
                'source_id' => $order->id,
                'payload' => ['order_number' => $order->number, 'total' => (int) $order->total],
            ];
            $values = array_filter(
                $values,
                fn ($value, $key) => Schema::hasColumn('leads', $key),
                ARRAY_FILTER_USE_BOTH
            );
            \App\Services\LeadService::capture($values);
        } catch (Throwable) {
            // Lead capture is optional.
        }
    }
}
