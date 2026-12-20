<?php
namespace App\Models\Concerns;
use App\Models\Site;
use App\Support\CurrentSite;
use App\Support\Modules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/**
 * Multisite scoping for the main content models. When the multisite module
 * is off, or no site was resolved from the domain, queries are unscoped so
 * existing single-site installs keep working unchanged. Rows with a null
 * site_id belong to the primary site and are visible on it.
 */
trait BelongsToSite
{
    protected static function bootBelongsToSite(): void
    {
        static::addGlobalScope('site', function (Builder $query): void {
            if (!Modules::enabled('multisite')) return;
            $site = CurrentSite::get();
            if (!$site) return;
            $table = $query->getModel()->getTable();
            if ($site->is_primary) {
                $query->where(fn ($q) => $q->whereNull("{$table}.site_id")->orWhere("{$table}.site_id", $site->id));
            } else {
                $query->where("{$table}.site_id", $site->id);
            }
        });
        static::creating(function ($model): void {
            if (empty($model->site_id) && CurrentSite::id()) $model->site_id = CurrentSite::id();
        });
    }
    public function site(): BelongsTo { return $this->belongsTo(Site::class); }
}
