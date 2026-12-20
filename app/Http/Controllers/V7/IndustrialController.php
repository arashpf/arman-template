<?php
namespace App\Http\Controllers\V7;

use App\Models\PurchaseRequest;
use App\Models\SparePart;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\Industries\IndustrialService;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Industrial front (v8 Blade + v7 JSON compatibility, URLs unchanged).
 * /spare-parts renders the catalog + purchase-request (RFQ) form for
 * browsers; /spare-parts/{id} is the new v8 spec page. Cost price is
 * never exposed publicly, in Blade or JSON.
 */
class IndustrialController extends V7Controller
{
    /** Public spare-part catalog (no cost price exposed). */
    public function spareParts(Request $request)
    {
        $query = SparePart::where('is_active', true)->with('warehouse');
        if ($request->filled('q')) {
            $q = '%'.$request->string('q').'%';
            $query->where(fn ($w) => $w->where('name', 'like', $q)->orWhere('sku', 'like', $q));
        }
        if ($request->filled('warehouse_id')) $query->where('warehouse_id', $request->integer('warehouse_id'));
        if ($request->boolean('in_stock')) $query->where('quantity', '>', 0);
        $items = $query->orderBy('name')->paginate($this->perPage($request))->withQueryString();
        if ($this->wantsJson($request)) {
            return response()->json($items->through(fn (SparePart $p) => $this->presentPart($p)));
        }

        return $this->industryView('industrial.spare-parts', [
            'parts' => $items,
            'filters' => $request->only(['q', 'warehouse_id', 'in_stock']),
            // Warehouse names are public catalog metadata (already in JSON);
            // the staff-only full list stays policy-checked below.
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name', 'city']),
        ]);
    }

    /** v8 spec page for one spare part (new URL, nothing replaced). */
    public function sparePartShow(Request $request, int $id)
    {
        $part = SparePart::where('is_active', true)->with(['warehouse', 'product'])->findOrFail($id);
        if ($this->wantsJson($request)) {
            return response()->json(['data' => $this->presentPart($part, true)]);
        }
        $related = SparePart::where('is_active', true)->whereKeyNot($part->id)
            ->when($part->warehouse_id, fn ($q) => $q->where('warehouse_id', $part->warehouse_id))
            ->orderBy('name')->limit(4)->get();

        return $this->industryView('industrial.spare-part-show', [
            'part' => $part,
            'related' => $related,
        ]);
    }

    private function presentPart(SparePart $p, bool $full = false): array
    {
        $data = [
            'id' => $p->id, 'sku' => $p->sku, 'name' => $p->name, 'unit' => $p->unit,
            'quantity' => (int) $p->quantity, 'sale_price' => $p->sale_price,
            'warehouse' => $p->warehouse?->name, 'in_stock' => (int) $p->quantity > 0,
        ];
        if ($full && $p->product) {
            $data['product'] = [
                'title' => $p->product->title, 'slug' => $p->product->slug,
                'specs' => $p->product->specs ?? [],
            ];
        }

        return $data;
    }

    /** Staff-only warehouse/supplier lists. */
    public function warehouses(Request $request)
    {
        abort_unless($request->user()?->can('viewAny', Warehouse::class), 403);
        return response()->json(['data' => Warehouse::where('is_active', true)->get()
            ->map(fn (Warehouse $w) => ['id' => $w->id, 'name' => $w->name, 'code' => $w->code, 'city' => $w->city])->all()]);
    }

    public function suppliers(Request $request)
    {
        abort_unless($request->user()?->can('viewAny', Supplier::class), 403);
        return response()->json(['data' => Supplier::where('is_active', true)->get()
            ->map(fn (Supplier $s) => ['id' => $s->id, 'name' => $s->name, 'phone' => $s->phone, 'email' => $s->email])->all()]);
    }

    /** Public purchase/RFQ request (rate-limited + honeypot at the route). */
    public function storePurchaseRequest(Request $request)
    {
        $this->assertNotBot($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'warehouse_id' => ['nullable', 'integer'],
            'supplier_id' => ['nullable', 'integer'],
            'needed_at' => ['nullable', 'date', 'after_or_equal:today'],
            'note' => ['nullable', 'string', 'max:2000'],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.title' => ['required_with:items', 'string', 'max:190'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_price' => ['nullable', 'integer', 'min:0'],
        ]);
        // Referenced rows must exist on this site (global scope applies).
        if (!empty($data['warehouse_id'])) Warehouse::findOrFail($data['warehouse_id']);
        if (!empty($data['supplier_id'])) Supplier::findOrFail($data['supplier_id']);
        $items = $data['items'] ?? [];
        $purchase = PurchaseRequest::create([
            'warehouse_id' => $data['warehouse_id'] ?? null,
            'supplier_id' => $data['supplier_id'] ?? null,
            'requested_by' => $request->user()?->id,
            'title' => $data['title'],
            'items' => $items,
            'estimated_total' => IndustrialService::estimateTotal($items),
            'status' => 'pending',
            'needed_at' => $data['needed_at'] ?? null,
            'note' => $data['note'] ?? null,
        ]);
        return $this->respond($request, ['id' => $purchase->id, 'status' => $purchase->status,
            'estimated_total' => (int) $purchase->estimated_total], 'درخواست خرید ثبت شد.', 201);
    }

    public function transitionPurchase(Request $request, int $id)
    {
        $data = $request->validate(['status' => ['required', 'string',
            'in:pending,approved,rejected,ordered,received,cancelled']]);
        $purchase = PurchaseRequest::findOrFail($id);
        abort_unless($request->user()?->can('update', $purchase), 403);
        try {
            IndustrialService::transitionPurchase($purchase, $data['status'], $request->user());
        } catch (RuntimeException $e) {
            return $this->fail($request, $e);
        }
        return $this->respond($request, ['id' => $purchase->id, 'status' => $data['status']], 'وضعیت درخواست خرید به‌روز شد.');
    }

    public function adjustStock(Request $request, int $id)
    {
        $data = $request->validate([
            'delta' => ['required', 'integer', 'min:-100000', 'max:100000'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $part = SparePart::findOrFail($id);
        abort_unless($request->user()?->can('update', $part), 403);
        try {
            IndustrialService::adjustStock($part, (int) $data['delta'], $data['reason'] ?? null);
        } catch (RuntimeException $e) {
            return $this->fail($request, $e);
        }
        return $this->respond($request, ['id' => $part->id, 'quantity' => (int) $part->fresh()->quantity], 'موجودی به‌روز شد.');
    }
}
