<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class MenuItem extends Model
{
    protected $fillable = ['menu_id','parent_id','title','url','target','sort_order','is_active'];
    protected $casts = ['menu_id'=>'integer','parent_id'=>'integer','sort_order'=>'integer','is_active'=>'boolean'];
    public function menu(): BelongsTo { return $this->belongsTo(Menu::class); }
    public function parent(): BelongsTo { return $this->belongsTo(self::class, 'parent_id'); }
    public function children(): HasMany { return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id'); }
    public function getHrefAttribute(): string
    {
        // v6: protocol-relative (//evil.example) and javascript: menu
        // links are neutralised; see App\Support\SafeUrl.
        return \App\Support\SafeUrl::href($this->url);
    }
}
