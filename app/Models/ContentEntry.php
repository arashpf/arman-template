<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ContentEntry extends Model
{
    use HasUniqueSlug, BelongsToSite, LogsActivity, HasTranslations;
    protected $fillable = ['content_type_id','title','slug','excerpt','body','cover_media_id','data','meta_title','meta_description','sort_order','is_published','site_id'];
    protected $casts = ['data'=>'array','sort_order'=>'integer','is_published'=>'boolean','cover_media_id'=>'integer'];
    public function type(): BelongsTo { return $this->belongsTo(ContentType::class, 'content_type_id'); }
    public function cover(): BelongsTo { return $this->belongsTo(Media::class, 'cover_media_id'); }
    public function scopePublished(Builder $q): Builder { return $q->where('is_published', true)->orderBy('sort_order')->orderByDesc('id'); }
    public function getRouteKeyName(): string { return 'slug'; }
    public function fieldValue(string $key): mixed { return $this->data[$key] ?? null; }
    public function seoTitle(): string
    {
        return (string) ($this->translated('meta_title') ?: $this->translated('title'));
    }
    public function seoDescription(): string
    {
        $text = $this->translated('meta_description') ?: $this->translated('excerpt')
            ?: \Illuminate\Support\Str::limit(\App\Support\HtmlSanitizer::plainText((string) $this->translated('body')), 160);
        return trim((string) $text);
    }
}
