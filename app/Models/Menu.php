<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Menu extends Model
{
    use BelongsToSite, LogsActivity;
    protected $fillable = ['name','location','is_active','site_id'];
    protected $casts = ['is_active'=>'boolean'];
    public function items(): HasMany { return $this->hasMany(MenuItem::class)->orderBy('sort_order')->orderBy('id'); }
    public function rootItems(): HasMany { return $this->items()->whereNull('parent_id')->where('is_active', true)->with(['children' => fn ($q) => $q->where('is_active', true)]); }
    public static function forLocation(string $location): ?self
    {
        $siteId = \App\Support\CurrentSite::id();
        if ($siteId) {
            $menu = static::withoutGlobalScope('site')
                ->where('location', "site-{$siteId}-{$location}")
                ->where('is_active', true)->with('rootItems')->first();
            if ($menu) return $menu;
        }
        return static::where('location', $location)->where('is_active', true)->with('rootItems')->first();
    }
}
