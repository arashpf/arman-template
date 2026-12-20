<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** Arman v5 growth layer model. */
class BookingProvider extends Model
{
    use BelongsToSite;
    protected $fillable = ['site_id','name','title','bio','is_active','sort_order'];
    protected $casts = ['is_active'=>'boolean','sort_order'=>'integer'];
    public function services(): HasMany { return $this->hasMany(BookingService::class,'provider_id'); }
    public function scopeActive(Builder $q): Builder { return $q->where('is_active',true)->orderBy('sort_order')->orderBy('id'); }
}
