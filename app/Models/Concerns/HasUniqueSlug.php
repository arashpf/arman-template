<?php
namespace App\Models\Concerns;
use App\Support\CurrentSite;
use App\Support\Slugger;
use Illuminate\Support\Facades\Schema;
trait HasUniqueSlug
{
    protected static function bootHasUniqueSlug(): void
    {
        static::saving(function ($model): void {
            // Slugs are unique per site (v3); existing links never change when
            // only the title is edited.
            if (Schema::hasColumn($model->getTable(), 'site_id') && empty($model->site_id)) {
                $model->site_id = CurrentSite::id()
                    ?? (Schema::hasTable('sites') ? \App\Models\Site::primary()?->id : null);
            }
            $base = Slugger::make($model->slug ?: ($model->title ?? $model->name ?? 'item'));
            $slug = $base; $i = 2;
            $siteId = $model->site_id ?? null;
            while (static::query()->withoutGlobalScope('site')->where('slug', $slug)
                ->when(Schema::hasColumn($model->getTable(), 'site_id'),
                    fn ($q) => $siteId ? $q->where('site_id', $siteId) : $q->whereNull('site_id'))
                ->when($model->exists, fn ($q) => $q->whereKeyNot($model->getKey()))
                ->exists()) {
                $slug = $base.'-'.$i++;
            }
            $model->slug = $slug;
        });
    }
}
