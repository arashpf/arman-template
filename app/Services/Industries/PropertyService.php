<?php
namespace App\Services\Industries;

use App\Models\Property;
use App\Models\PropertyViewingRequest;
use App\Models\User;
use App\Services\LeadService;
use App\Support\Modules;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

/** Real estate (v7): filtered listing + viewing request with CRM lead. */
class PropertyService
{
    public static function search(Request $request, int $perPage = 15): LengthAwarePaginator
    {
        $query = Property::published();
        foreach (['deal_type', 'property_type', 'city'] as $field) {
            if ($request->filled($field)) $query->where($field, $request->string($field));
        }
        if ($request->filled('district')) {
            $query->where('district', 'like', '%'.$request->string('district').'%');
        }
        if ($request->filled('q')) {
            $q = '%'.$request->string('q').'%';
            $query->where(fn ($w) => $w->where('title', 'like', $q)->orWhere('description', 'like', $q));
        }
        foreach (['min_price' => '>=', 'max_price' => '<='] as $field => $op) {
            if ($request->filled($field)) $query->where('price', $op, $request->integer($field));
        }
        if ($request->filled('min_area')) $query->where('area', '>=', $request->integer('min_area'));
        if ($request->filled('rooms')) $query->where('rooms', '>=', $request->integer('rooms'));
        return $query->paginate(max(1, min(50, $perPage)))->withQueryString();
    }

    public static function requestViewing(Property $property, array $data, ?User $user = null, ?string $ip = null): PropertyViewingRequest
    {
        $viewing = PropertyViewingRequest::create([
            'site_id' => $property->site_id,
            'property_id' => $property->id,
            'user_id' => $user?->id,
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'preferred_at' => $data['preferred_at'] ?? null,
            'status' => 'new',
            'note' => $data['note'] ?? null,
            'ip_address' => $ip,
        ]);
        LeadService::capture([
            'site_id' => $property->site_id, 'source' => 'booking', 'type' => 'booking',
            'name' => $viewing->name, 'phone' => $viewing->phone, 'email' => $viewing->email,
            'subject' => 'درخواست بازدید: '.$property->title,
            'message' => $viewing->note,
            'source_type' => PropertyViewingRequest::class, 'source_id' => $viewing->id,
            'ip_address' => $ip,
        ]);
        Modules::hook('property.viewing_requested', $viewing);
        return $viewing;
    }
}
