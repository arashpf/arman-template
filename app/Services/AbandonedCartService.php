<?php
namespace App\Services;
use App\Models\AbandonedCart;
use App\Models\Order;
use App\Support\Cart;
use App\Support\Commerce;
use App\Support\CurrentSite;
use Illuminate\Support\Facades\Schema;
use Throwable;
/**
 * Records abandoned carts when the visitor left contact details (mini-cart
 * capture / checkout) and commerce_abandoned_cart_enabled is on. One open
 * row per site + email (preferred) or phone; ordering marks it recovered.
 * All failures are swallowed: tracking must never break shopping.
 */
class AbandonedCartService
{
    public static function recordFromCart(?array $contact = null): ?AbandonedCart
    {
        try {
            if (!Commerce::abandonedCartEnabled() || !Schema::hasTable('abandoned_carts')) return null;
            $contact = $contact ?? Cart::contact();
            $email = isset($contact['email']) && $contact['email'] !== ''
                ? mb_strtolower(trim((string) $contact['email'])) : null;
            $phone = isset($contact['phone']) && $contact['phone'] !== ''
                ? trim((string) $contact['phone']) : null;
            if (!$email && !$phone) return null;

            $lines = Cart::lines();
            if ($lines->isEmpty()) return null;

            $siteId = CurrentSite::id();
            $query = AbandonedCart::withoutGlobalScope('site')
                ->where('site_id', $siteId)->whereNull('recovered_at');
            $existing = $email
                ? (clone $query)->where('email', $email)->latest('id')->first()
                : (clone $query)->where('phone', $phone)->latest('id')->first();

            $values = [
                'site_id' => $siteId,
                'user_id' => auth()->id(),
                'email' => $email,
                'phone' => $phone,
                'name' => $contact['name'] ?? auth()->user()?->name,
                'items' => $lines->map(fn (array $line) => [
                    'key' => $line['key'],
                    'product_id' => $line['product']->id,
                    'variant_id' => $line['variant']?->id,
                    'title' => $line['product']->title,
                    'variant_label' => $line['variant']?->label(),
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'total' => $line['total'],
                ])->values()->all(),
                'total' => Cart::total(),
                'coupon_code' => Cart::coupon()?->code,
                'shipping_method_id' => Cart::shippingMethod()?->id,
                'last_activity_at' => now(),
            ];

            if ($existing) {
                $existing->update($values);
                return $existing->fresh();
            }
            return AbandonedCart::create($values);
        } catch (Throwable) {
            return null;
        }
    }

    /** Mark the matching open abandoned cart recovered by this order. */
    public static function markRecovered(Order $order): void
    {
        try {
            if (!Schema::hasTable('abandoned_carts')) return;
            $email = $order->customer_email ? mb_strtolower(trim($order->customer_email)) : null;
            $phone = $order->customer_phone ? trim($order->customer_phone) : null;
            if (!$email && !$phone) return;
            AbandonedCart::withoutGlobalScope('site')
                ->where('site_id', $order->site_id)
                ->whereNull('recovered_at')
                ->where(function ($query) use ($email, $phone): void {
                    if ($email) $query->orWhere('email', $email);
                    if ($phone) $query->orWhere('phone', $phone);
                })
                ->update(['recovered_at' => now(), 'order_id' => $order->id]);
        } catch (Throwable) {
            // Recovery bookkeeping must not break checkout.
        }
    }
}
