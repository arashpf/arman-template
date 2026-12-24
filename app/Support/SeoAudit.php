<?php
namespace App\Support;

use App\Models\Article;
use App\Models\Media;
use App\Models\Page;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\SeoBacklink;
use App\Models\SeoChecklistItem;
use App\Models\SeoKeyword;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;

/** v16 professional SEO center: audit, score, internal-link suggestions. */
class SeoAudit
{
    public const CHECKLIST = [
        'search_console' => 'اتصال Google Search Console و ثبت سایت‌مپ',
        'analytics' => 'اتصال Google Analytics',
        'keyword_map' => 'نقشه کلمات کلیدی هر صفحه مشخص شده',
        'meta' => 'متا تایتل و توضیحات همه صفحه‌های مهم کامل است',
        'schema' => 'اسکیمای محصول/سازمان/مقاله فعال است',
        'internal_links' => 'لینک‌سازی داخلی بین صفحه‌ها انجام شده',
        'backlinks' => 'برنامه بک‌لینک‌سازی ماهانه در حال اجراست',
        'speed' => 'سرعت موبایل و Core Web Vitals بررسی شده',
        'alt' => 'متن جایگزین همه عکس‌های مهم کامل است',
        'redirects' => 'ریدایرکت صفحه‌های حذف‌شده/تغییرکرده ثبت شده',
    ];

    public static function siteId(): ?int { return CurrentSite::id(); }

    private static function scoped($query)
    {
        $id = self::siteId();
        return $id ? $query->where(fn ($q) => $q->where('site_id', $id)->orWhereNull('site_id')) : $query;
    }

    public static function contentRows(): array
    {
        $rows = [];
        foreach ([['برگه', Page::class, '/'], ['محصول', Product::class, '/products/'], ['مقاله', Article::class, '/articles/']] as [$label, $model, $prefix]) {
            foreach (self::scoped($model::query())->get() as $item) {
                $rows[] = [
                    'type' => $label, 'id' => $item->id, 'title' => $item->title,
                    'url' => $prefix.$item->slug,
                    'meta_title' => $item->meta_title, 'meta_description' => $item->meta_description,
                    'body' => (string) ($item->body ?? $item->description ?? $item->excerpt ?? ''),
                    'published' => (bool) ($item->is_published ?? true),
                ];
            }
        }
        return $rows;
    }

    public static function issues(): array
    {
        $rows = self::contentRows();
        $issues = [];
        $titles = [];
        foreach ($rows as $r) { $t = trim((string) ($r['meta_title'] ?: $r['title'])); if ($t !== '') $titles[$t][] = $r; }
        foreach ($titles as $t => $group) {
            if (count($group) > 1) $issues[] = ['level' => 'warning', 'title' => 'عنوان تکراری', 'detail' => $t.' ('.count($group).' مورد)'];
        }
        $knownUrls = array_column($rows, 'url');
        foreach ($rows as $r) {
            if (!$r['published']) continue;
            if (!trim((string) $r['meta_title'])) $issues[] = ['level' => 'warning', 'title' => 'متا تایتل خالی', 'detail' => $r['type'].' «'.$r['title'].'»'];
            if (!trim((string) $r['meta_description'])) $issues[] = ['level' => 'error', 'title' => 'توضیحات متا خالی', 'detail' => $r['type'].' «'.$r['title'].'»'];
            if (mb_strlen(trim((string) $r['meta_description'])) > 160) $issues[] = ['level' => 'warning', 'title' => 'توضیحات متا طولانی', 'detail' => $r['type'].' «'.$r['title'].'»'];
            if (preg_match_all('/href=["\'](\/[^"\']*)["\']/i', $r['body'], $m)) {
                foreach (array_unique($m[1]) as $href) {
                    $path = rtrim(parse_url($href, PHP_URL_PATH) ?? $href, '/') ?: '/';
                    $known = array_map(fn ($u) => rtrim($u, '/') ?: '/', $knownUrls);
                    if (!in_array($path, $known, true) && !str_starts_with($path, '/storage') && !str_starts_with($path, '/products') && $path !== '/contact' && $path !== '/about') {
                        $issues[] = ['level' => 'error', 'title' => 'لینک داخلی خراب احتمالی', 'detail' => $href.' در «'.$r['title'].'»'];
                    }
                }
            }
        }
        $noAlt = self::scoped(Media::query())->where(fn ($q) => $q->whereNull('alt')->orWhere('alt', ''))->count();
        if ($noAlt > 0) $issues[] = ['level' => 'warning', 'title' => 'عکس بدون alt', 'detail' => $noAlt.' رسانه متن جایگزین ندارد'];
        return $issues;
    }

    public static function score(): array
    {
        $rows = array_filter(self::contentRows(), fn ($r) => $r['published']);
        $total = max(1, count($rows));
        $metaOk = count(array_filter($rows, fn ($r) => trim((string) $r['meta_title']) && trim((string) $r['meta_description'])));
        $issues = self::issues();
        $errors = count(array_filter($issues, fn ($i) => $i['level'] === 'error'));
        $warnings = count($issues) - $errors;
        $checklist = self::checklistProgress();
        $score = (int) round(max(0, min(100,
            ($metaOk / $total) * 45 + $checklist['percent'] * 0.30 + 25 - min(25, $errors * 4 + $warnings * 2)
        )));
        return ['score' => $score, 'content' => count($rows), 'meta_ok' => $metaOk,
            'errors' => $errors, 'warnings' => $warnings, 'checklist' => $checklist];
    }

    public static function checklistProgress(): array
    {
        $done = 0;
        if (Schema::hasTable('seo_checklist_items')) {
            $done = SeoChecklistItem::where('site_id', self::siteId())->where('is_done', true)
                ->whereIn('item_key', array_keys(self::CHECKLIST))->count();
        }
        $total = count(self::CHECKLIST);
        return ['done' => $done, 'total' => $total, 'percent' => $total ? (int) round($done / $total * 100) : 0];
    }

    /** Suggest internal links: shared words between titles, not already linked. */
    public static function internalLinkSuggestions(int $limit = 20): array
    {
        $rows = array_values(array_filter(self::contentRows(), fn ($r) => $r['published']));
        $out = [];
        foreach ($rows as $a) {
            foreach ($rows as $b) {
                if ($a['url'] === $b['url'] || str_contains($a['body'], $b['url'])) continue;
                $wordsA = array_filter(preg_split('/\s+/u', $a['title']) ?: [], fn ($w) => mb_strlen($w) > 2);
                $shared = array_filter($wordsA, fn ($w) => str_contains($b['title'], $w));
                if ($shared) $out[] = ['from' => $a['title'], 'from_url' => $a['url'],
                    'to' => $b['title'], 'to_url' => $b['url'], 'anchor' => $b['title']];
                if (count($out) >= $limit) return $out;
            }
        }
        return $out;
    }

    public static function report(): array
    {
        $keywords = Schema::hasTable('seo_keywords')
            ? SeoKeyword::where('site_id', self::siteId())->latest()->get() : collect();
        $backlinks = Schema::hasTable('seo_backlinks')
            ? SeoBacklink::where('site_id', self::siteId())->latest()->get() : collect();
        return [
            'score' => self::score(), 'issues' => self::issues(),
            'keywords' => $keywords, 'backlinks' => $backlinks,
            'suggestions' => self::internalLinkSuggestions(),
            'redirects' => Schema::hasTable('redirects') ? Redirect::latest()->limit(50)->get() : collect(),
            'analytics_id' => Setting::get('analytics_id'),
            'search_console_id' => Setting::get('search_console_id'),
            'checklist' => self::CHECKLIST,
            'checklist_done' => Schema::hasTable('seo_checklist_items')
                ? SeoChecklistItem::where('site_id', self::siteId())->where('is_done', true)->pluck('item_key')->all() : [],
        ];
    }
}
