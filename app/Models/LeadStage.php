<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** Arman v5 growth layer model. */
class LeadStage extends Model
{
    use BelongsToSite, HasUniqueSlug;
    public const KINDS=['open'=>'باز','won'=>'برنده (پایانی)','lost'=>'باخته (پایانی)'];
    protected $fillable = ['site_id','name','slug','color','sort_order','kind','is_default','is_active'];
    protected $casts = ['sort_order'=>'integer','is_default'=>'boolean','is_active'=>'boolean'];
    public function leads(): HasMany { return $this->hasMany(Lead::class,'stage_id'); }
    public function scopeActive(Builder $q): Builder { return $q->where('is_active',true)->orderBy('sort_order')->orderBy('id'); }
        public static function defaultStage(?int $siteId=null): ?self {
            if (!\Illuminate\Support\Facades\Schema::hasTable('lead_stages')) return null;
            return static::withoutGlobalScopes()->where('is_active',true)
                ->where(fn($q)=>$q->where('site_id',$siteId)->orWhereNull('site_id'))
                ->orderByRaw('site_id is null')->orderByDesc('is_default')->orderBy('sort_order')->first();
        }
}
