<?php
namespace App\Services\Industries;

use App\Models\KitchenTicket;
use App\Models\TableOrder;
use App\Services\StatusTransitionService;
use App\Support\Modules;
use Illuminate\Database\Eloquent\Collection;

/** Kitchen display (v7): ticket per table order, forward-only flow. */
class KitchenService
{
    /** Idempotent: one ticket per table order (unique table_order_id). */
    public static function ticketFor(TableOrder $order, string $station = 'kitchen'): KitchenTicket
    {
        $existing = KitchenTicket::withoutGlobalScopes()
            ->where('table_order_id', $order->id)->first();
        if ($existing) return $existing;
        $ticket = KitchenTicket::create([
            'site_id' => $order->site_id,
            'table_order_id' => $order->id,
            'number' => $order->number,
            'station' => array_key_exists($station, KitchenTicket::STATIONS) ? $station : 'kitchen',
            'status' => 'queued',
            'items_snapshot' => $order->items()->get()->map(fn ($i) => [
                'title' => $i->title, 'quantity' => (int) $i->quantity, 'price' => (int) $i->price,
            ])->all(),
            'note' => $order->note,
            'queued_at' => now(),
        ]);
        Modules::hook('kitchen.ticket_queued', $ticket);
        return $ticket;
    }

    public static function transition(KitchenTicket $ticket, string $to): KitchenTicket
    {
        StatusTransitionService::assertAllowed('kitchen_ticket', $ticket->status, $to);
        $updates = ['status' => $to];
        foreach (['preparing' => 'started_at', 'ready' => 'ready_at', 'served' => 'served_at'] as $status => $column) {
            if ($to === $status) $updates[$column] = now();
        }
        $ticket->update($updates);
        // Keep the linked table order in sync through its own guard.
        if ($ticket->table_order_id && in_array($to, ['preparing', 'ready', 'served', 'cancelled'], true)) {
            $order = TableOrder::withoutGlobalScopes()->find($ticket->table_order_id);
            if ($order && StatusTransitionService::allowed('table_order', $order->status, $to)) {
                \App\Services\TableOrderService::transition($order, $to);
            }
        }
        Modules::hook('kitchen.ticket_'.$to, $ticket);
        return $ticket->refresh();
    }

    public static function board(?string $station = null): Collection
    {
        return KitchenTicket::open()
            ->when($station, fn ($q) => $q->where('station', $station))
            ->with('tableOrder')->get();
    }
}
