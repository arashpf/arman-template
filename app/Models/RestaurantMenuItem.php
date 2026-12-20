<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
/** Arman v5 growth layer model. */
class RestaurantMenuItem extends Model
{
    use BelongsToSite;
    protected $fillable = ['site_id','title','category','description','price','is_available','is_featured','sort_order'];
    protected $casts = ['price'=>'integer','is_available'=>'boolean','is_featured'=>'boolean','sort_order'=>'integer'];
    public function scopeAvailable(Builder $q): Builder { return $q->where('is_available',true)->orderBy('sort_order')->orderBy('id'); }
}
