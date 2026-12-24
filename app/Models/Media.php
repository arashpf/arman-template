<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    use BelongsToSite;
    protected $fillable = ['disk', 'path', 'filename', 'mime_type', 'size', 'alt', 'folder_id', 'title', 'caption', 'site_id', 'variants', 'width', 'height'];
    protected $casts = ['variants' => 'array', 'width' => 'integer', 'height' => 'integer', 'size' => 'integer'];
    public function folder(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(MediaFolder::class, 'folder_id'); }
    protected $appends = ['url'];

    /** v14: media URLs are relative (/storage/...) so they keep working
     *  on the customer's own domain after zip delivery. */
    public static function relativeUrl(?string $url): string
    {
        $url = trim((string) $url);
        if ($url === '') return '';
        $path = parse_url($url, PHP_URL_PATH);
        if (is_string($path) && str_contains($path, '/storage/')) {
            return '/storage/'.ltrim(substr($path, strpos($path, '/storage/') + 9), '/');
        }
        return $url;
    }

    public function getUrlAttribute(): string
    {
        if (($this->disk ?: 'public') === 'public') {
            return '/storage/'.ltrim((string) $this->path, '/');
        }
        return self::relativeUrl(\Storage::disk($this->disk)->url($this->path));
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/') && $this->mime_type !== 'image/svg+xml';
    }

    public function isVideo(): bool
    {
        return str_starts_with((string) $this->mime_type, 'video/');
    }

    /** URL of a generated variant (thumb|medium|large, optional _webp), original as fallback. */
    public function variantUrl(string $size = 'medium'): string
    {
        return isset($this->variants[$size]['url']) ? self::relativeUrl($this->variants[$size]['url']) : $this->url;
    }

    /** srcset attribute from generated variants (+ original), empty when none. */
    public function srcset(): string
    {
        $parts = [];
        foreach ((array) $this->variants as $name => $variant) {
            if (str_ends_with($name, '_webp') || empty($variant['url']) || empty($variant['width'])) continue;
            $parts[] = self::relativeUrl($variant['url']).' '.(int) $variant['width'].'w';
        }
        if ($parts && $this->width) $parts[] = $this->url.' '.(int) $this->width.'w';
        return implode(', ', $parts);
    }

    public function webpSrcset(): string
    {
        $parts = [];
        foreach ((array) $this->variants as $name => $variant) {
            if (!str_ends_with($name, '_webp') || empty($variant['url']) || empty($variant['width'])) continue;
            $parts[] = self::relativeUrl($variant['url']).' '.(int) $variant['width'].'w';
        }
        return implode(', ', $parts);
    }
}