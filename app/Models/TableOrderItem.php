<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Arman v5 growth layer model. */
class TableOrderItem extends Model
{
    protected $fillable = ['table_order_id','menu_item_id','title','price','quantity','note'];
    protected $casts = ['price'=>'integer','quantity'=>'integer'];
    public function order(): BelongsTo { return $this->belongsTo(TableOrder::class,'table_order_id'); }
    public function menuItem(): BelongsTo { return $this->belongsTo(RestaurantMenuItem::class,'menu_item_id'); }
}
