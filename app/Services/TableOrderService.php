<?php
namespace App\Services;

use App\Models\RestaurantMenuItem;
use App\Models\RestaurantTable;
use App\Models\TableOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/** Restaurant table ordering: menu snapshot prices, kitchen status flow.
 * V6: optional payment at the table through the normal Order/gateway/
 * offline-receipt flow (purpose=table_order); cash stays unpaid-online. */
class TableOrderService
{
    /**
     * @param array<int,int> $quantities menu_item_id => quantity
     */
    public static function place(?RestaurantTable $table, array $quantities, array $customer = []): TableOrder
    {
        $quantities = array_filter(array_map('intval', $quantities), fn ($q) => $q > 0 && $q <= 50);
        if (!$quantities) throw new RuntimeException('سبد سفارش خالی است.');

        return DB::transaction(function () use ($table, $quantities, $customer): TableOrder {
            $items = RestaurantMenuItem::withoutGlobalScopes()
                ->whereIn('id', array_keys($quantities))->where('is_available', true)
                ->lockForUpdate()->get()->keyBy('id');
            if ($items->count() !== count($quantities)) {
                throw new RuntimeException('بعضی اقلام انتخابی دیگر موجود نیستند؛ منو را تازه کنید.');
            }
            $total = 0;
            foreach ($quantities as $id => $qty) $total += (int) $items[$id]->price * $qty;

            $order = TableOrder::create([
                'site_id' => $table?->site_id,
                'restaurant_table_id' => $table?->id,
                'number' => 'T'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
                'customer_name' => $customer['name'] ?? null,
                'phone' => $customer['phone'] ?? null,
                'status' => 'new',
                'total' => $total,
                'note' => $customer['note'] ?? null,
            ] + (\Illuminate\Support\Facades\Schema::hasColumn('table_orders', 'payment_status') ? [
                'access_token' => Str::random(48),
                'payment_status' => ($customer['payment_method'] ?? 'cash') === 'cash' ? 'cash' : 'unpaid',
                'payment_method' => $customer['payment_method'] ?? 'cash',
                'paid_amount' => 0,
            ] : []));
            foreach ($quantities as $id => $qty) {
                $order->items()->create([
                    'menu_item_id' => $id,
                    'title' => $items[$id]->title,
                    'price' => (int) $items[$id]->price,
                    'quantity' => $qty,
                ]);
            }
            return $order->load('items', 'table');
        });
    }

    /** Kitchen flow guard: only forward moves (or cancel from early states). */
    public static function transition(TableOrder $order, string $to): TableOrder
    {
        $flow = [
            'new' => ['preparing', 'cancelled'],
            'preparing' => ['ready', 'cancelled'],
            'ready' => ['served'],
            'served' => [],
            'cancelled' => [],
        ];
        if (!in_array($to, $flow[$order->status] ?? [], true)) {
            throw new RuntimeException('تغییر وضعیت سفارش از «'.$order->statusLabel().'» به این وضعیت مجاز نیست.');
        }
        $updates = ['status' => $to];
        foreach (['preparing' => 'preparing_at', 'ready' => 'ready_at', 'served' => 'served_at'] as $status => $column) {
            if ($to === $status && \Illuminate\Support\Facades\Schema::hasColumn('table_orders', $column)) {
                $updates[$column] = now();
            }
        }
        $order->update($updates);
        if ($to === 'cancelled' && $order->order_id) {
            $linked = \App\Models\Order::find($order->order_id);
            if ($linked) OrderService::cancelAndRefund($linked, null, 'لغو سفارش سر میز');
        }
        return $order->refresh();
    }

    /** Create/reuse the linked payable Order for online/offline table payment. */
    public static function paymentOrder(TableOrder $order, string $paymentMethod = 'zibal'): \App\Models\Order
    {
        if ($order->isPaid()) throw new RuntimeException('این سفارش قبلاً پرداخت شده است.');
        if ($order->status === 'cancelled') throw new RuntimeException('این سفارش لغوشده است.');
        $linked = OrderService::createPurposeOrder(
            'table_order', $order->id, (int) $order->total,
            'سفارش رستوران '.$order->number.($order->table ? ' — '.$order->table->name : ''),
            ['name' => $order->customer_name, 'phone' => $order->phone],
            $paymentMethod === 'offline' ? 'offline' : 'zibal',
            null, $order->site_id,
        );
        if (\Illuminate\Support\Facades\Schema::hasColumn('table_orders', 'order_id')) {
            $order->forceFill([
                'order_id' => $linked->id, 'payment_method' => $paymentMethod,
                'payment_status' => $linked->isPaid() ? 'paid' : 'unpaid',
            ])->saveQuietly();
        }
        if ($linked->isPaid()) OrderService::syncPurposePayment($linked);
        return $linked;
    }
}
