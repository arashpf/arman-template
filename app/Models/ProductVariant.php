<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/**
 * A purchasable variant of a product (size/colour/plan...).
 * attributes is a free-form JSON map, e.g. {"رنگ":"مشکی","سایز":"L"}.
 * A null price falls back to the product price.
 */
class ProductVariant extends Model
{
    protected $fillable = [
        'product_id','name','sku','attributes','price','sale_price','stock',
        'manage_stock','is_active','sort_order','sort','cost_price','reorder_point',
    ];
    protected $casts = [
        'product_id'=>'integer','attributes'=>'array','price'=>'integer',
        'sale_price'=>'integer','stock'=>'integer','manage_stock'=>'boolean',
        'is_active'=>'boolean','sort_order'=>'integer',
        'cost_price'=>'integer','reorder_point'=>'integer',
    ];

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** `sort` is an alias of the sort_order column. */
    public function getSortAttribute(): int { return (int) ($this->attributes['sort_order'] ?? 0); }
    public function setSortAttribute(mixed $value): void { $this->attributes['sort_order'] = (int) $value; }

    public function label(): string
    {
        $parts = array_filter(array_map(
            fn ($v) => is_scalar($v) ? (string) $v : null,
            (array) ($this->getAttribute('attributes') ?? [])
        ));
        $label = trim((string) $this->name);
        if ($parts !== []) $label .= ($label !== '' ? ' — ' : '').implode(' / ', $parts);
        return $label !== '' ? $label : ('گزینه '.$this->id);
    }

    /** Variant price honouring the product's sale window. */
    public function effectivePrice(): ?int
    {
        $price = $this->price ?? $this->product?->price;
        if ($price === null) return null;
        $sale = $this->sale_price;
        if ($sale !== null && $sale < $price && ($this->product?->saleWindowOpen() ?? true)) {
            return (int) $sale;
        }
        return (int) $price;
    }

    public function inStock(int $quantity = 1): bool
    {
        if (!$this->is_active) return false;
        return !$this->manage_stock || (int) $this->stock >= $quantity;
    }
}
