<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
/**
 * Shipping / delivery method. Weight limits are in kilograms (matching
 * Product::$weight); cities is a JSON list of city names (empty = everywhere).
 * is_pickup methods are customer pickup and normally cost 0.
 */
class ShippingMethod extends Model
{
    use BelongsToSite;
    protected $fillable = [
        'site_id','title','cost','free_over','min_weight','max_weight','cities',
        'delivery_days','is_pickup','is_active','sort_order',
    ];
    protected $casts = [
        'site_id'=>'integer','cost'=>'integer','free_over'=>'integer',
        'min_weight'=>'float','max_weight'=>'float','cities'=>'array',
        'delivery_days'=>'integer','is_pickup'=>'boolean',
        'is_active'=>'boolean','sort_order'=>'integer',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** Normalized city list (trimmed, lower-cased); empty means all cities. */
    public function cityList(): array
    {
        return array_values(array_filter(array_map(
            fn ($city) => mb_strtolower(trim((string) $city)),
            (array) ($this->cities ?? [])
        )));
    }

    public function isAvailableFor(float $weightKg = 0.0, ?string $city = null): bool
    {
        if (!$this->is_active) return false;
        if ($this->min_weight !== null && $weightKg < (float) $this->min_weight) return false;
        if ($this->max_weight !== null && $weightKg > (float) $this->max_weight) return false;
        $cities = $this->cityList();
        if ($cities !== [] && $city !== null && trim($city) !== ''
            && !in_array(mb_strtolower(trim($city)), $cities, true)) {
            return false;
        }
        return true;
    }

    /** Cost for an order, or null when this method cannot serve it. */
    public function costFor(int $afterDiscountTotal, float $weightKg = 0.0, ?string $city = null): ?int
    {
        if (!$this->isAvailableFor($weightKg, $city)) return null;
        if ($this->free_over !== null && $afterDiscountTotal >= $this->free_over) return 0;
        return (int) $this->cost;
    }
}
