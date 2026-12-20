<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** Arman v7 real-estate listing. */
class Property extends Model
{
    use BelongsToSite, HasUniqueSlug, HasFactory;
    public const DEAL_TYPES=['sale'=>'فروش','rent'=>'اجاره'];
    public const TYPES=['apartment'=>'آپارتمان','villa'=>'ویلا','house'=>'خانه','land'=>'زمین','office'=>'اداری','shop'=>'تجاری','warehouse'=>'انبار'];
    public const STATUSES=['draft'=>'پیش‌نویس','published'=>'منتشرشده','sold'=>'فروخته‌شده','rented'=>'اجاره‌رفته','archived'=>'بایگانی'];
    protected $fillable=['site_id','agent_id','title','slug','description','deal_type','property_type','price','deposit','monthly_rent','city','district','address','area','rooms','bathrooms','floor','year_built','features','media_ids','latitude','longitude','status','is_featured','sort_order'];
    protected $casts=['price'=>'integer','deposit'=>'integer','monthly_rent'=>'integer','area'=>'integer','rooms'=>'integer','bathrooms'=>'integer','floor'=>'integer','year_built'=>'integer','features'=>'array','media_ids'=>'array','latitude'=>'float','longitude'=>'float','is_featured'=>'boolean','sort_order'=>'integer'];
    public function agent(): BelongsTo { return $this->belongsTo(User::class,'agent_id'); }
    public function viewings(): HasMany { return $this->hasMany(PropertyViewingRequest::class)->latest('id'); }
    public function scopePublished(Builder $q): Builder { return $q->where('status','published')->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('id'); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? (string)$this->status; }
    public function getRouteKeyName(): string { return 'slug'; }
}
