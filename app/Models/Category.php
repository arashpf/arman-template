<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Category extends Model
{
    use HasUniqueSlug, BelongsToSite, LogsActivity;
    protected $fillable = ['name','slug','type','description','sort_order','is_active','site_id'];
    protected $casts = ['sort_order'=>'integer','is_active'=>'boolean'];
    public function articles(): HasMany { return $this->hasMany(Article::class); }
    public function products(): HasMany { return $this->hasMany(Product::class); }
    public function scopeActiveFor(Builder $query, string $type): Builder
    {
        return $query->where('is_active', true)->whereIn('type', [$type, 'both'])->orderBy('sort_order')->orderBy('name');
    }
    public function getRouteKeyName(): string { return 'slug'; }
}
