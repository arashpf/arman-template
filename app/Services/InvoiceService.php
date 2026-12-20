<?php
namespace App\Services;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use App\Support\Commerce;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Throwable;
/**
 * Printable invoice data + digital download links for an order.
 * Downloads are only listed once the order is fully paid; the download
 * controller re-checks ownership/token and payment on every request.
 */
class InvoiceService
{
    /** Invoice URL for the owner, or with the guest token when $withToken. */
    public static function invoiceUrl(Order $order, bool $withToken = true): string
    {
        $params = ['number' => $order->number];
        if ($withToken) $params['token'] = $order->ensureInvoiceToken();
        if (Route::has('invoice.show')) return route('invoice.show', $params);
        return url('/invoice/'.$order->number.($withToken ? '?token='.$params['token'] : ''));
    }

    /**
     * Signed, expiring download URL for one order item (7 days). The guest
     * invoice token rides along so the link also works logged-out; the
     * controller accepts signature OR owner OR token, always after checking
     * the order is fully paid.
     */
    public static function downloadUrl(Order $order, OrderItem $item): ?string
    {
        if (!$order->isPaid() || !$item->isDownloadable()) return null;
        $params = [
            'number' => $order->number,
            'item' => $item->id,
            'token' => $order->ensureInvoiceToken(),
        ];
        if (Route::has('download.item')) {
            $hours = (int) (Commerce::raw('commerce_download_link_expiry_hours') ?? 0);
            $expiry = $hours > 0 ? now()->addHours(min(8760, $hours)) : now()->addDays(7);
            return URL::temporarySignedRoute('download.item', $expiry, $params);
        }
        return url('/download/'.$order->number.'/'.$item->id.'?token='.$params['token']);
    }

    /**
     * Downloadable items of a fully-paid order.
     *
     * @return Collection<int,array{item:OrderItem,title:string,url:?string}>
     */
    public static function downloadsFor(Order $order): Collection
    {
        if (!$order->isPaid()) return collect();
        $order->loadMissing('items.product');
        return $order->items
            ->filter(fn (OrderItem $item) => $item->isDownloadable())
            ->map(fn (OrderItem $item) => [
                'item' => $item,
                'title' => $item->displayTitle(),
                'url' => self::downloadUrl($order, $item),
            ])
            ->values();
    }

    /** Checkout-field values with labels, for invoice/account display. */
    public static function checkoutFieldRows(Order $order): array
    {
        $values = (array) ($order->checkout_fields ?? []);
        $labels = (array) ($values['_labels'] ?? []);
        unset($values['_labels']);
        $rows = [];
        foreach ($values as $key => $value) {
            if ($value === null || $value === '') continue;
            $rows[] = [
                'key' => $key,
                'label' => $labels[$key] ?? $key,
                'value' => is_bool($value) ? ($value ? 'بله' : 'خیر') : (string) $value,
            ];
        }
        return $rows;
    }

    private static function setting(string $key): ?string
    {
        try {
            $value = Setting::get($key);
            return filled($value) ? (string) $value : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Everything the printable invoice view needs. Seller details come from
     * site settings (site_name / address / phone / email / economic code)
     * when present.
     */
    public static function data(Order $order): array
    {
        $order->loadMissing(['items.product', 'items.variant', 'payments', 'installments', 'shippingMethod']);
        return [
            'order' => $order,
            'invoice_number' => $order->invoice_number ?: $order->number,
            'invoice_title' => self::setting('commerce_invoice_title') ?: 'فاکتور فروش',
            'invoice_footer_text' => self::setting('commerce_invoice_footer_text'),
            'issued_at' => $order->created_at,
            'seller' => [
                'name' => self::setting('commerce_invoice_seller_name') ?? self::setting('site_name'),
                'address' => self::setting('address') ?? self::setting('site_address'),
                'phone' => self::setting('phone') ?? self::setting('site_phone'),
                'email' => self::setting('email') ?? self::setting('site_email'),
                'economic_code' => self::setting('commerce_invoice_economic_code')
                    ?? self::setting('economic_code') ?? self::setting('site_economic_code'),
            ],
            'buyer' => [
                'name' => $order->customer_name,
                'company' => $order->company,
                'economic_code' => $order->economic_code,
                'email' => $order->customer_email,
                'phone' => $order->customer_phone,
                'city' => $order->city,
                'postal_code' => $order->postal_code,
                'address' => $order->address,
            ],
            'items' => $order->items,
            // V8: frozen dynamic-pricing snapshot totals (never recomputed).
            'dynamic_savings' => (int) $order->items->sum(
                fn ($item) => -min(0, (int) ($item->dynamic_adjustment ?? 0)) * (int) $item->quantity),
            'subtotal' => (int) $order->subtotal,
            'discount_total' => (int) $order->discount_total,
            'shipping_total' => (int) $order->shipping_total,
            'tax_total' => (int) $order->tax_total,
            'tax_included' => Commerce::taxIncluded(),
            'total' => (int) $order->total,
            'paid_amount' => (int) $order->paid_amount,
            'balance_due' => $order->balanceDue(),
            'is_paid' => $order->isPaid(),
            'status' => $order->status,
            'status_label' => $order->statusLabel(),
            'payment_method' => $order->payment_method,
            'payment_method_label' => $order->payment_method
                ? PaymentMethodService::label($order->payment_method) : null,
            'shipping_method' => $order->shippingMethod,
            'coupon_code' => $order->coupon_code,
            'checkout_fields' => self::checkoutFieldRows($order),
            'payments' => $order->payments,
            'installments' => $order->installments,
            'downloads' => self::downloadsFor($order),
            'invoice_url' => self::invoiceUrl($order),
        ];
    }
}
