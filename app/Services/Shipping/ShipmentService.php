<?php
namespace App\Services\Shipping;

use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use App\Support\Modules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * Professional shipping (v8): create shipments for orders through a
 * Carrier, printable label data, tracking code/status timeline and
 * customer notification on every status change (via NotificationHub).
 */
class ShipmentService
{
    /** Allowed status transitions (forward-only, returns/cancel terminal-ish). */
    public const TRANSITIONS = [
        'pending' => ['label_created', 'shipped', 'cancelled'],
        'label_created' => ['shipped', 'cancelled'],
        'shipped' => ['in_transit', 'out_for_delivery', 'delivered', 'returned'],
        'in_transit' => ['out_for_delivery', 'delivered', 'returned'],
        'out_for_delivery' => ['delivered', 'returned', 'in_transit'],
        'delivered' => ['returned'],
        'returned' => [],
        'cancelled' => [],
    ];

    public static function enabled(): bool
    {
        return (bool) config('arman.v8.shipping.enabled', true)
            && Schema::hasTable('shipments');
    }

    /** Resolve a carrier by key; unknown keys fall back to manual handling. */
    public static function carrier(?string $key = null): Carrier
    {
        $key = $key ?: (string) config('arman.v8.shipping.default_carrier', 'manual');
        if (class_exists($key)) {
            $instance = app($key);
            if ($instance instanceof Carrier) return $instance;
        }
        return new ManualCarrier($key);
    }

    /** Create a shipment + label for an order. */
    public static function createForOrder(
        Order $order, ?string $carrierKey = null, ?string $trackingCode = null,
        ?User $actor = null,
    ): Shipment {
        if (!self::enabled()) throw new RuntimeException('ارسال حرفه‌ای فعال نیست یا مایگریشن نسخه ۸ اجرا نشده است.');
        $carrier = self::carrier($carrierKey);
        return DB::transaction(function () use ($order, $carrier, $trackingCode, $actor): Shipment {
            $shipment = Shipment::create([
                'site_id' => $order->site_id,
                'order_id' => $order->id,
                'carrier' => $carrier->key(),
                'tracking_code' => $trackingCode ? mb_substr(trim($trackingCode), 0, 120) : null,
                'status' => 'pending',
                'shipping_method_id' => $order->shipping_method_id,
            ]);
            $label = $carrier->createLabel($order, $shipment);
            if (!empty($label['ok'])) {
                $shipment->forceFill([
                    'tracking_code' => $label['tracking_code'] ?? $shipment->tracking_code,
                    'status' => 'label_created',
                    'meta' => array_merge((array) $shipment->meta, (array) ($label['meta'] ?? [])),
                ])->save();
            }
            $shipment->events()->create([
                'status' => $shipment->status,
                'note' => 'مرسوله ساخته شد'.($actor ? ' توسط '.$actor->name : ''),
                'occurred_at' => now(),
            ]);
            Modules::hook('shipment.created', $shipment);
            return $shipment->refresh();
        });
    }

    /**
     * Move a shipment to a new status (guarded transitions), record the
     * timeline event and notify the customer.
     */
    public static function transition(
        Shipment $shipment, string $to, ?string $note = null,
        ?string $location = null, ?string $trackingCode = null,
    ): Shipment {
        if (!array_key_exists($to, Shipment::STATUSES)) {
            throw new RuntimeException('وضعیت ارسال نامعتبر است.');
        }
        return DB::transaction(function () use ($shipment, $to, $note, $location, $trackingCode): Shipment {
            $locked = Shipment::withoutGlobalScopes()->lockForUpdate()->findOrFail($shipment->id);
            if ($locked->status !== $to
                && !in_array($to, self::TRANSITIONS[$locked->status] ?? [], true)) {
                throw new RuntimeException('انتقال وضعیت ارسال از «'.$locked->statusLabel().'» به «'.Shipment::STATUSES[$to].'» مجاز نیست.');
            }
            $locked->forceFill([
                'status' => $to,
                'tracking_code' => $trackingCode ? mb_substr(trim($trackingCode), 0, 120) : $locked->tracking_code,
                'shipped_at' => $to === 'shipped' ? ($locked->shipped_at ?? now()) : $locked->shipped_at,
                'delivered_at' => $to === 'delivered' ? now() : $locked->delivered_at,
            ])->save();
            $locked->events()->create([
                'status' => $to, 'note' => $note, 'location' => $location,
                'occurred_at' => now(),
            ]);
            Modules::hook('shipment.'.$to, $locked);
            self::notifyCustomer($locked);
            return $locked->refresh();
        });
    }

    /** Poll the carrier (when supported) and apply a changed status. */
    public static function syncFromCarrier(Shipment $shipment): Shipment
    {
        $status = self::carrier($shipment->carrier)->fetchStatus($shipment);
        if ($status && ($status['status'] ?? null) && $status['status'] !== $shipment->status) {
            return self::transition($shipment, (string) $status['status'],
                $status['note'] ?? null, $status['location'] ?? null);
        }
        return $shipment;
    }

    /**
     * Printable label payload (sender from settings, receiver from order).
     * The label view is a plain Blade page staff print from the browser.
     */
    public static function labelData(Shipment $shipment): array
    {
        $shipment->loadMissing('order.items');
        $order = $shipment->order;
        $setting = fn (string $key) => \App\Models\Setting::get($key);
        return [
            'shipment' => $shipment,
            'order' => $order,
            'carrier_label' => self::carrier($shipment->carrier)->label(),
            'tracking_code' => $shipment->tracking_code,
            'tracking_url' => $shipment->trackingUrl(),
            'sender' => [
                'name' => $setting('commerce_invoice_seller_name') ?? $setting('site_name'),
                'phone' => $setting('phone') ?? $setting('site_phone'),
                'address' => $setting('address') ?? $setting('site_address'),
            ],
            'receiver' => [
                'name' => $order?->customer_name,
                'phone' => $order?->customer_phone,
                'city' => $order?->city,
                'postal_code' => $order?->postal_code,
                'address' => $order?->address,
            ],
            'items' => $order?->items ?? collect(),
            'cod_amount' => $order && $order->payment_method === 'cod' ? $order->balanceDue() : 0,
        ];
    }

    private static function notifyCustomer(Shipment $shipment): void
    {
        if (!config('arman.v8.shipping.notify_customer', true)) return;
        try {
            $order = $shipment->order()->withoutGlobalScopes()->first();
            if (!$order) return;
            $variables = [
                'customer_name' => $order->customer_name,
                'order_number' => $order->number,
                'tracking_code' => $shipment->tracking_code ?? '',
                'shipment_status' => $shipment->statusLabel(),
                'tracking_url' => $shipment->trackingUrl() ?? '',
            ];
            if ($order->user_id && ($user = User::find($order->user_id))) {
                \App\Services\Notifications\NotificationHub::sendToUser(
                    $user, 'shipment_status', $variables,
                    ['sms', 'email', 'panel'], $order->site_id);
            } elseif ($order->customer_phone) {
                \App\Services\Notifications\NotificationHub::send(
                    'sms', $order->customer_phone, 'shipment_status', $variables,
                    siteId: $order->site_id);
            }
        } catch (Throwable) {
            // Customer notification must never block a status update.
        }
    }
}
