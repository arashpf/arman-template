<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Arman v8: a signed-in user's saved search query + filter set. */
class SavedSearch extends Model
{
    use BelongsToSite;

    protected $fillable = ['site_id', 'user_id', 'name', 'query', 'filters', 'locale'];

    protected $casts = ['filters' => 'array'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Relative URL that re-runs this search (filters as query string). */
    public function url(): string
    {
        $params = array_filter(array_merge(
            ['q' => $this->query],
            (array) ($this->filters ?? []),
        ), fn ($v) => $v !== null && $v !== '');
        $prefix = $this->locale === 'en' ? '/en' : '';

        return url($prefix.'/search'.($params ? '?'.http_build_query($params) : ''));
    }
}
