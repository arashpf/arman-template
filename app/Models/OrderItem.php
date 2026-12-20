<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class OrderItem extends Model
{
    protected $fillable = [
        'order_id','product_id','variant_id','title','price','quantity','total',
        'product_type','meta',
        // V7 marketplace snapshot
        'vendor_id','commission_amount','vendor_amount',
        // V8 dynamic-pricing + cost snapshot
        'base_price','dynamic_adjustment','dynamic_price_rule_id','dynamic_rule_name','unit_cost',
    ];
    protected $casts = [
        'product_id'=>'integer','variant_id'=>'integer','price'=>'integer',
        'quantity'=>'integer','total'=>'integer','meta'=>'array','vendor_id'=>'integer',
        'commission_amount'=>'integer','vendor_amount'=>'integer',
        'base_price'=>'integer','dynamic_adjustment'=>'integer',
        'dynamic_price_rule_id'=>'integer','unit_cost'=>'integer',
    ];

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function vendor(): BelongsTo { return $this->belongsTo(Vendor::class); }
    public function variant(): BelongsTo { return $this->belongsTo(ProductVariant::class, 'variant_id'); }
    public function dynamicPriceRule(): BelongsTo { return $this->belongsTo(DynamicPriceRule::class, 'dynamic_price_rule_id'); }

    /** True when a dynamic-pricing rule changed this line's unit price. */
    public function hasDynamicPricing(): bool
    {
        return $this->dynamic_price_rule_id !== null && (int) ($this->dynamic_adjustment ?? 0) !== 0;
    }

    /** Real line profit from the cost snapshot (null = cost unknown). */
    public function profit(): ?int
    {
        return $this->unit_cost === null ? null
            : (int) $this->total - (int) $this->unit_cost * (int) $this->quantity;
    }

    /** Snapshot type, falling back to the live product for legacy rows. */
    public function productType(): string
    {
        return $this->product_type ?: ($this->product?->productType() ?? 'physical');
    }

    public function isDownloadable(): bool
    {
        return $this->product !== null && $this->product->isDownloadable();
    }

    /** Display title including the variant snapshot when present. */
    public function displayTitle(): string
    {
        $variantLabel = $this->meta['variant_label'] ?? $this->variant?->label();
        return $variantLabel ? $this->title.' — '.$variantLabel : (string) $this->title;
    }
}
