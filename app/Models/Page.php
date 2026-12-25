<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Page extends Model
{
    use HasUniqueSlug, BelongsToSite, LogsActivity, HasTranslations;
    protected $fillable = ['title','slug','excerpt','body','cover_media_id','meta_title','meta_description','template','is_published','sort_order','site_id','blocks','is_home','custom_code','custom_code_mode','breadcrumb_enabled','breadcrumb_position','breadcrumb_font_size','breadcrumb_x_percent','breadcrumb_y_percent','breadcrumb_font_percent','breadcrumb_font_family','breadcrumb_custom_code','title_custom_code','description_custom_code'];
    protected $casts = ['is_published'=>'boolean','cover_media_id'=>'integer','sort_order'=>'integer','blocks'=>'array','is_home'=>'boolean'];
    public function cover(): BelongsTo { return $this->belongsTo(Media::class, 'cover_media_id'); }
    public function scopePublished(Builder $query): Builder { return $query->where('is_published', true)->orderBy('sort_order')->orderBy('title'); }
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
        return $this->slug && \Illuminate\Support\Facades\Route::has('pages.show')
            ? route('pages.show', $this->slug) : null;
    }
}
