<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $fillable = [
        'title', 'slug', 'excerpt', 'description',
        'cover_media_id', 'price', 'is_published', 'sort_order',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'price' => 'integer',
        'cover_media_id' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            if (empty($product->slug)) {
                $product->slug = Str::slug($product->title) ?: Str::random(8);
            }
        });
    }

    public function cover()
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true)
            ->orderBy('sort_order')
            ->orderByDesc('id');
    }
}