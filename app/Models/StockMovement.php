<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Signed stock movement ledger (v8); written by InventoryService only. */
class StockMovement extends Model
{
    use BelongsToSite;
    public const TYPES = ['receipt'=>'ورود خرید','adjust'=>'اصلاح موجودی','transfer_in'=>'انتقال ورودی','transfer_out'=>'انتقال خروجی','sale'=>'فروش','return'=>'برگشت'];
    protected $fillable = ['site_id','warehouse_id','product_id','variant_id','type','quantity','unit_cost','reference','created_by','note'];
    protected $casts = ['quantity'=>'integer','unit_cost'=>'integer','variant_id'=>'integer'];
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}
