<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Article extends Model
{
    use HasUniqueSlug, BelongsToSite, LogsActivity, HasTranslations;
    protected $fillable = ['title','slug','excerpt','body','cover_media_id','category_id','meta_title','meta_description','is_published','published_at','site_id','custom_code','custom_code_mode','breadcrumb_enabled','breadcrumb_position','breadcrumb_font_size','breadcrumb_x_percent','breadcrumb_y_percent','breadcrumb_font_percent','breadcrumb_font_family','breadcrumb_custom_code','title_custom_code','comments_custom_code','description_custom_code'];
    protected $attributes = ['body' => ''];
    protected $casts = ['is_published'=>'boolean','published_at'=>'datetime','cover_media_id'=>'integer','category_id'=>'integer'];
    public function cover(): BelongsTo { return $this->belongsTo(Media::class, 'cover_media_id'); }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }
    public function comments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->latest();
    }
    public function getRouteKeyName(): string { return 'slug'; }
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
    public function publicUrl(): ?string
    {
        return $this->slug && \Illuminate\Support\Facades\Route::has('articles.show')
            ? route('articles.show', $this->slug) : null;
    }
}
