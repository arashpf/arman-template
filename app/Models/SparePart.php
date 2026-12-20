<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Industrial spare part stock. Adjust quantity via IndustrialService only. */
class SparePart extends Model
{
    use BelongsToSite, HasFactory;
    protected $fillable=['site_id','warehouse_id','product_id','sku','name','unit','quantity','min_quantity','cost_price','sale_price','location','is_active'];
    protected $casts=['quantity'=>'integer','min_quantity'=>'integer','cost_price'=>'integer','sale_price'=>'integer','is_active'=>'boolean'];
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function scopeLowStock(Builder $q): Builder { return $q->where('is_active',true)->whereColumn('quantity','<=','min_quantity'); }
    public function isLowStock(): bool { return $this->is_active && (int)$this->quantity <= (int)$this->min_quantity; }
}
