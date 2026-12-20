<?php
namespace App\Http\Controllers\V7;

use App\Models\KitchenTicket;
use App\Models\TableOrder;
use App\Services\Industries\KitchenService;
use Illuminate\Http\Request;
use RuntimeException;

/** Kitchen display endpoints: staff only (policy-checked). */
class KitchenController extends V7Controller
{
    public function board(Request $request)
    {
        abort_unless($request->user()?->can('viewAny', KitchenTicket::class), 403);
        $station = $request->query('station');
        $tickets = KitchenService::board(is_string($station) ? $station : null);
        return response()->json(['data' => $tickets->map(fn (KitchenTicket $t) => [
            'id' => $t->id, 'number' => $t->number, 'station' => $t->station,
            'status' => $t->status, 'priority' => (int) $t->priority,
            'items' => $t->items_snapshot ?? [], 'note' => $t->note,
            'queued_at' => $t->queued_at?->toIso8601String(),
            'table' => $t->tableOrder?->restaurant_table_id,
        ])->all()]);
    }

    public function fromTableOrder(Request $request, int $tableOrderId)
    {
        abort_unless($request->user()?->can('create', KitchenTicket::class), 403);
        $data = $request->validate(['station' => ['nullable', 'string', 'max:20']]);
        $order = TableOrder::findOrFail($tableOrderId);
        $ticket = KitchenService::ticketFor($order, $data['station'] ?? 'kitchen');
        return $this->respond($request, ['id' => $ticket->id, 'status' => $ticket->status],
            'تیکت آشپزخانه ساخته شد.', 201);
    }

    public function transition(Request $request, int $id)
    {
        $data = $request->validate(['status' => ['required', 'string', 'in:preparing,ready,served,cancelled']]);
        $ticket = KitchenTicket::findOrFail($id);
        abort_unless($request->user()?->can('update', $ticket), 403);
        try {
            KitchenService::transition($ticket, $data['status']);
        } catch (RuntimeException $e) {
            return $this->fail($request, $e);
        }
        return $this->respond($request, ['id' => $ticket->id, 'status' => $data['status']], 'وضعیت تیکت به‌روز شد.');
    }
}
