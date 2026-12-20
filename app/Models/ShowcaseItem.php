<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ShowcaseItem extends Model
{
    use HasUniqueSlug, BelongsToSite, LogsActivity;
    public const TYPES = [
        'portfolio'=>'نمونه‌کار / پروژه','team'=>'عضو تیم','faq'=>'پرسش متداول',
        'certificate'=>'گواهی / مجوز','service'=>'خدمت',
    ];
    protected $fillable = ['type','title','slug','excerpt','body','cover_media_id','meta','sort_order','is_published','site_id'];
    protected $casts = ['meta'=>'array','sort_order'=>'integer','is_published'=>'boolean','cover_media_id'=>'integer'];
    public function cover(): BelongsTo { return $this->belongsTo(Media::class, 'cover_media_id'); }
    public function scopePublished(Builder $q): Builder { return $q->where('is_published', true)->orderBy('sort_order')->orderByDesc('id'); }
    public function scopeOfType(Builder $q, string $type): Builder { return $q->where('type', $type); }
    public function typeLabel(): string { return self::TYPES[$this->type] ?? $this->type; }
    public function getRouteKeyName(): string { return 'slug'; }
}
