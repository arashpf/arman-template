<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Dynamic pricing rule: product/category + audience + quantity window. */
class DynamicPriceRule extends Model
{
    use BelongsToSite;
    public const AUDIENCES=['all'=>'همه','guest'=>'مهمان','customer'=>'مشتری','b2b'=>'B2B / همکار'];
    protected $fillable=['site_id','name','product_id','category_id','audience','min_quantity','discount_percent','fixed_price','priority','starts_at','ends_at','is_active'];
    protected $casts=['min_quantity'=>'integer','discount_percent'=>'float','fixed_price'=>'integer','priority'=>'integer','starts_at'=>'datetime','ends_at'=>'datetime','is_active'=>'boolean'];
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function scopeLive(Builder $q): Builder
    {
        return $q->where('is_active',true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at','<=',now()))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at','>=',now()));
    }
}
