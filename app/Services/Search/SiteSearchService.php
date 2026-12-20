<?php

namespace App\Services\Search;

use App\Models\Article;
use App\Models\ContentEntry;
use App\Models\Course;
use App\Models\Doctor;
use App\Models\LearningPath;
use App\Models\Page;
use App\Models\Product;
use App\Models\Property;
use App\Models\ShowcaseItem;
use App\Models\SparePart;
use App\Support\GrowthModules;
use App\Support\I18n;
use App\Support\Modules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Ranked site search (v8): Persian normalisation, synonyms and bounded
 * typo tolerance on top of the existing published-only, site-scoped
 * models. Candidate retrieval stays in SQL (LIKE over exact + synonym +
 * Arabic-keyboard variants); ranking is done in PHP with PersianText.
 * A small fuzzy fallback scans recent titles when SQL found almost
 * nothing, so a one-letter typo still finds the item.
 *
 * Only public, published content is ever returned — the same visibility
 * rules as the front pages (module gates + published scopes).
 */
class SiteSearchService
{
    /** Hard cap for the fuzzy title scan, per type. */
    private const FUZZY_SCAN_LIMIT = 300;

    /**
     * @return array<string, Collection> grouped results keyed by type:
     *         products, articles, pages, showcase, contentEntries,
     *         courses, properties, doctors, learningPaths, spareParts
     */
    public static function search(string $query, int $perType = 12): array
    {
        $empty = collect();
        $result = [
            'products' => $empty, 'articles' => $empty, 'pages' => $empty,
            'showcase' => $empty, 'contentEntries' => $empty, 'courses' => $empty,
            'properties' => $empty, 'doctors' => $empty,
            'learningPaths' => $empty, 'spareParts' => $empty,
        ];
        $query = trim($query);
        if ($query === '') {
            return $result;
        }
        $expanded = PersianText::expand($query);
        $tokens = array_merge($expanded['exact'], $expanded['synonyms']);
        if ($tokens === []) {
            return $result;
        }

        $result['products'] = self::ranked(
            Product::published()->with(['cover', 'category']),
            ['title', 'excerpt', 'description', 'sku'], $query, $expanded, $tokens, $perType,
            fn ($p) => [$p->title, $p->excerpt, $p->description],
        );
        if (Modules::enabled('blog')) {
            $result['articles'] = self::ranked(
                Article::published()->with(['cover', 'category']),
                ['title', 'excerpt', 'body'], $query, $expanded, $tokens, $perType,
                fn ($a) => [$a->title, $a->excerpt, $a->body],
            );
        }
        $result['pages'] = self::ranked(
            Page::published()->with('cover'),
            ['title', 'excerpt', 'body'], $query, $expanded, $tokens, $perType,
            fn ($p) => [$p->title, $p->excerpt, $p->body],
        );
        $result['showcase'] = self::ranked(
            ShowcaseItem::published()->with('cover'),
            ['title', 'excerpt', 'body'], $query, $expanded, $tokens, $perType,
            fn ($s) => [$s->title, $s->excerpt, $s->body],
        );
        if (Modules::enabled('custom_content')) {
            $result['contentEntries'] = self::ranked(
                ContentEntry::published()->with(['cover', 'type']),
                ['title', 'excerpt', 'body'], $query, $expanded, $tokens, $perType,
                fn ($c) => [$c->title, $c->excerpt, $c->body],
            );
        }
        if (Schema::hasTable('courses') && GrowthModules::enabled('courses')) {
            $result['courses'] = self::ranked(
                Course::published()->reorder(),
                ['title', 'excerpt', 'description'], $query, $expanded, $tokens, $perType,
                fn ($c) => [$c->title, $c->excerpt, $c->description],
            );
        }
        if (Modules::enabled('real_estate') && Schema::hasTable('properties')) {
            $result['properties'] = self::ranked(
                Property::published(),
                ['title', 'description', 'city', 'district'], $query, $expanded, $tokens, $perType,
                fn ($p) => [$p->title, trim(($p->city ?? '').' '.($p->district ?? '')), $p->description],
            );
        }
        if (Modules::enabled('clinic') && Schema::hasTable('doctors')) {
            $result['doctors'] = self::ranked(
                Doctor::active(),
                ['name', 'specialty', 'bio'], $query, $expanded, $tokens, $perType,
                fn ($d) => [$d->name, $d->specialty, $d->bio],
            );
        }
        if (Modules::enabled('learning_paths') && Schema::hasTable('learning_paths')) {
            $result['learningPaths'] = self::ranked(
                LearningPath::published(),
                ['title', 'description'], $query, $expanded, $tokens, $perType,
                fn ($p) => [$p->title, $p->description],
            );
        }
        if (Modules::enabled('industrial_ops') && Schema::hasTable('spare_parts')) {
            $result['spareParts'] = self::ranked(
                SparePart::where('is_active', true)->with('warehouse'),
                ['name', 'sku'], $query, $expanded, $tokens, $perType,
                fn ($p) => [$p->name, $p->sku, null],
            );
        }

        return $result;
    }

    /** Flat, score-ordered suggestions for the live-search endpoint. */
    public static function suggest(string $query, int $limit = 12): array
    {
        $en = I18n::current() === 'en';
        $labels = [
            'products' => $en ? 'Product' : 'محصول',
            'articles' => $en ? 'Article' : 'مقاله',
            'pages' => $en ? 'Page' : 'برگه',
            'courses' => $en ? 'Course' : 'دوره',
            'properties' => $en ? 'Property' : 'ملک',
            'doctors' => $en ? 'Doctor' : 'پزشک',
            'learningPaths' => $en ? 'Learning path' : 'مسیر یادگیری',
            'spareParts' => $en ? 'Spare part' : 'قطعه یدکی',
        ];
        $items = [];
        foreach (self::search($query, 5) as $type => $collection) {
            if (!isset($labels[$type])) {
                continue;
            }
            foreach ($collection as $model) {
                $title = (string) ($model->title ?? $model->name ?? '');
                if ($title === '') {
                    continue;
                }
                $items[] = [
                    'type' => $labels[$type],
                    'title' => $title,
                    'url' => self::urlFor($type, $model),
                    'score' => (int) ($model->search_score ?? 0),
                ];
            }
        }
        usort($items, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_map(
            fn ($i) => ['type' => $i['type'], 'title' => $i['title'], 'url' => $i['url']],
            array_slice($items, 0, max(1, min(20, $limit))),
        );
    }

    private static function urlFor(string $type, object $model): string
    {
        $slug = (string) ($model->slug ?? '');
        $prefix = I18n::current() === 'en' ? '/en' : '';

        return match ($type) {
            'products' => Route::has('products.show') && $prefix === ''
                ? route('products.show', $slug) : url($prefix.'/products/'.$slug),
            'articles' => url($prefix.'/articles/'.$slug),
            'pages' => url($prefix.'/page/'.$slug),
            'courses' => url('/courses/'.$slug),
            'properties' => url($prefix.'/properties/'.$slug),
            'doctors' => url($prefix.'/clinic/doctors').'?doctor='.$slug,
            'learningPaths' => url($prefix.'/learning-paths/'.$slug),
            'spareParts' => url($prefix.'/spare-parts/'.$model->id),
            default => url('/'),
        };
    }

    /**
     * SQL candidates (any token in any field) -> PHP relevance ranking.
     * Falls back to a bounded fuzzy title scan when SQL finds < 3 rows.
     */
    private static function ranked(Builder $base, array $fields, string $query, array $expanded, array $tokens, int $limit, callable $textOf): Collection
    {
        $candidates = (clone $base)
            ->where(function (Builder $w) use ($fields, $tokens): void {
                foreach ($tokens as $token) {
                    foreach (PersianText::likeVariants($token) as $variant) {
                        foreach ($fields as $field) {
                            $w->orWhere($field, 'like', '%'.$variant.'%');
                        }
                    }
                }
            })
            ->limit(60)
            ->get();

        if ($candidates->count() < 3) {
            // Typo fallback: scan recent titles only (bounded, title-only
            // columns are already loaded by the model query).
            $seen = $candidates->pluck('id')->all();
            $scan = (clone $base)->reorder()->orderByDesc('id')
                ->limit(self::FUZZY_SCAN_LIMIT)->get()
                ->reject(fn ($m) => in_array($m->id, $seen, true));
            $candidates = $candidates->concat($scan);
        }

        return $candidates
            ->map(function ($model) use ($query, $expanded, $textOf) {
                [$title, $excerpt, $body] = $textOf($model);
                $model->search_score = PersianText::score($query, $expanded, $title, $excerpt, $body)
                    + (!empty($model->is_featured) ? 3 : 0);

                return $model;
            })
            ->filter(fn ($m) => $m->search_score > 0)
            ->sortByDesc('search_score')
            ->take($limit)
            ->values();
    }
}
