<?php
namespace App\Http\Controllers\V7;

use App\Models\Media;
use App\Models\Property;
use App\Services\Industries\PropertyService;
use Illuminate\Http\Request;

/**
 * Real estate front (v8 Blade + v7 JSON compatibility).
 * Browsers get themed list/detail views; JSON consumers keep the exact
 * v7 payload via Accept: application/json, ?format=json or
 * X-Arman-Format: json. URLs are unchanged (/properties, /properties/{slug}).
 */
class PropertyController extends V7Controller
{
    public function index(Request $request)
    {
        $items = PropertyService::search($request, $this->perPage($request));
        if ($this->wantsJson($request)) {
            return response()->json($items->through(fn (Property $p) => $this->present($p)));
        }
        $cities = Property::published()->reorder()
            ->whereNotNull('city')->where('city', '!=', '')
            ->distinct()->orderBy('city')->pluck('city');

        return $this->industryView('real-estate.index', [
            'properties' => $items,
            'cities' => $cities,
            'filters' => $request->only(['q', 'deal_type', 'property_type', 'city', 'district', 'min_price', 'max_price', 'min_area', 'rooms']),
        ]);
    }

    public function show(Request $request, string $slug)
    {
        $property = Property::published()->where('slug', $slug)->firstOrFail();
        if ($this->wantsJson($request)) {
            return response()->json(['data' => $this->present($property, true)]);
        }
        $media = collect();
        if (!empty($property->media_ids)) {
            $media = Media::whereIn('id', (array) $property->media_ids)->get()
                ->sortBy(fn ($m) => array_search($m->id, (array) $property->media_ids, true))->values();
        }
        $similar = Property::published()->whereKeyNot($property->id)
            ->when($property->city, fn ($q) => $q->where('city', $property->city))
            ->when($property->deal_type, fn ($q) => $q->where('deal_type', $property->deal_type))
            ->limit(3)->get();

        return $this->industryView('real-estate.show', [
            'property' => $property,
            'media' => $media,
            'similar' => $similar,
        ]);
    }

    public function storeViewing(Request $request, string $slug)
    {
        $this->assertNotBot($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'preferred_at' => ['nullable', 'date', 'after:now'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $property = Property::published()->where('slug', $slug)->firstOrFail();
        $viewing = PropertyService::requestViewing($property, $data, $request->user(), $request->ip());
        return $this->respond($request, ['id' => $viewing->id, 'status' => $viewing->status],
            'درخواست بازدید ثبت شد.', 201);
    }

    private function present(Property $p, bool $full = false): array
    {
        return array_filter([
            'id' => $p->id, 'title' => $p->title, 'slug' => $p->slug,
            'deal_type' => $p->deal_type, 'property_type' => $p->property_type,
            'price' => $p->price, 'deposit' => $p->deposit, 'monthly_rent' => $p->monthly_rent,
            'city' => $p->city, 'district' => $p->district, 'area' => $p->area,
            'rooms' => $p->rooms, 'bathrooms' => $p->bathrooms, 'is_featured' => (bool) $p->is_featured,
            'description' => $full ? $p->description : null,
            'address' => $full ? $p->address : null,
            'features' => $full ? ($p->features ?? []) : null,
            'media_ids' => $full ? ($p->media_ids ?? []) : null,
            'latitude' => $full ? $p->latitude : null, 'longitude' => $full ? $p->longitude : null,
        ], fn ($v) => $v !== null);
    }
}
