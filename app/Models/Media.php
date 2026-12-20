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

    public function getUrlAttribute(): string
    {
        return \Storage::disk($this->disk)->url($this->path);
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
        return $this->variants[$size]['url'] ?? $this->url;
    }

    /** srcset attribute from generated variants (+ original), empty when none. */
    public function srcset(): string
    {
        $parts = [];
        foreach ((array) $this->variants as $name => $variant) {
            if (str_ends_with($name, '_webp') || empty($variant['url']) || empty($variant['width'])) continue;
            $parts[] = $variant['url'].' '.(int) $variant['width'].'w';
        }
        if ($parts && $this->width) $parts[] = $this->url.' '.(int) $this->width.'w';
        return implode(', ', $parts);
    }

    public function webpSrcset(): string
    {
        $parts = [];
        foreach ((array) $this->variants as $name => $variant) {
            if (!str_ends_with($name, '_webp') || empty($variant['url']) || empty($variant['width'])) continue;
            $parts[] = $variant['url'].' '.(int) $variant['width'].'w';
        }
        return implode(', ', $parts);
    }
}