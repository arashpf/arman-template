<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Per-warehouse stock row (v8); variant_id 0 means no variant. */
class WarehouseStock extends Model
{
    use BelongsToSite;
    protected $fillable = ['site_id','warehouse_id','product_id','variant_id','quantity','reorder_point','average_cost'];
    protected $casts = ['quantity'=>'integer','reorder_point'=>'integer','average_cost'=>'integer','variant_id'=>'integer'];
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function variant(): BelongsTo { return $this->belongsTo(ProductVariant::class, 'variant_id'); }
    public function value(): int { return max(0, (int) $this->quantity) * (int) ($this->average_cost ?? $this->product?->cost_price ?? 0); }
}
