<?php
namespace App\Services;

use App\Models\FormSubmission;
use App\Models\Lead;
use App\Models\Order;
use App\Models\PageView;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Schema;

/**
 * Reports over the privacy-first page_views table plus conversion counts
 * from existing tables (form submissions / leads / orders). Unique visitors
 * are distinct daily hashes, so a multi-day range counts a returning person
 * once per day — that is the privacy trade-off and is labelled as such.
 */
class AnalyticsReport
{
    public static function summary(CarbonInterface $from, CarbonInterface $to, ?int $siteId = null): array
    {
        $views = self::viewsQuery($from, $to, $siteId);
        $totalViews = (clone $views)->count();
        $uniques = (clone $views)->distinct()->count('visitor_hash');

        $formSubmissions = self::countBetween(FormSubmission::class, 'created_at', $from, $to);
        $leads = self::countBetween(Lead::class, 'created_at', $from, $to, $siteId);
        $orders = self::countBetween(Order::class, 'created_at', $from, $to, $siteId);
        $paidOrders = Schema::hasTable('orders')
            ? Order::query()->whereNotNull('paid_at')
                ->whereBetween('paid_at', [$from, $to])
                ->when($siteId, fn ($q) => $q->where('site_id', $siteId))->count()
            : 0;

        return [
            'views' => $totalViews,
            'unique_visitors' => $uniques,
            'form_submissions' => $formSubmissions,
            'leads' => $leads,
            'orders' => $orders,
            'paid_orders' => $paidOrders,
            // Conversions per 100 unique daily visitors.
            'form_conversion_rate' => self::rate($formSubmissions, $uniques),
            'lead_conversion_rate' => self::rate($leads, $uniques),
            'order_conversion_rate' => self::rate($orders, $uniques),
        ];
    }

    /** @return array<int, array{path:string, views:int, uniques:int}> */
    public static function topPages(CarbonInterface $from, CarbonInterface $to, ?int $siteId = null, int $limit = 20): array
    {
        return self::viewsQuery($from, $to, $siteId)
            ->selectRaw('path, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as uniques')
            ->groupBy('path')->orderByDesc('views')->limit($limit)
            ->get()->map(fn ($r) => [
                'path' => $r->path, 'views' => (int) $r->views, 'uniques' => (int) $r->uniques,
            ])->all();
    }

    /** @return array<int, array{source:string, views:int, uniques:int}> */
    public static function topSources(CarbonInterface $from, CarbonInterface $to, ?int $siteId = null, int $limit = 20): array
    {
        return self::viewsQuery($from, $to, $siteId)
            ->selectRaw("COALESCE(referrer_host, 'direct') as source, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as uniques")
            ->groupBy('source')->orderByDesc('views')->limit($limit)
            ->get()->map(fn ($r) => [
                'source' => $r->source === 'direct' ? 'مستقیم / بدون ارجاع' : $r->source,
                'views' => (int) $r->views, 'uniques' => (int) $r->uniques,
            ])->all();
    }

    /** Daily series for the dashboard chart/table. */
    public static function daily(CarbonInterface $from, CarbonInterface $to, ?int $siteId = null): array
    {
        $rows = self::viewsQuery($from, $to, $siteId)
            ->selectRaw('DATE(viewed_at) as day, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as uniques')
            ->groupBy('day')->orderBy('day')->get()
            ->keyBy(fn ($r) => (string) $r->day);

        $out = [];
        for ($day = $from->copy()->startOfDay(); $day->lte($to); $day->addDay()) {
            $key = $day->toDateString();
            $out[] = [
                'day' => $key,
                'views' => (int) ($rows[$key]->views ?? 0),
                'uniques' => (int) ($rows[$key]->uniques ?? 0),
            ];
        }
        return $out;
    }

    public static function devices(CarbonInterface $from, CarbonInterface $to, ?int $siteId = null): array
    {
        $labels = ['desktop' => 'دسکتاپ', 'mobile' => 'موبایل', 'tablet' => 'تبلت', 'unknown' => 'نامشخص'];
        return self::viewsQuery($from, $to, $siteId)
            ->selectRaw('device, COUNT(*) as views')->groupBy('device')->orderByDesc('views')
            ->get()->map(fn ($r) => [
                'device' => $labels[$r->device] ?? $r->device, 'views' => (int) $r->views,
            ])->all();
    }

    private static function viewsQuery(CarbonInterface $from, CarbonInterface $to, ?int $siteId)
    {
        return PageView::withoutGlobalScopes()
            ->whereBetween('viewed_at', [$from, $to])
            ->when($siteId, fn ($q) => $q->where(fn ($w) => $w->where('site_id', $siteId)->orWhereNull('site_id')));
    }

    private static function countBetween(string $model, string $column, CarbonInterface $from, CarbonInterface $to, ?int $siteId = null): int
    {
        $table = (new $model)->getTable();
        if (!Schema::hasTable($table)) return 0;
        return $model::query()->whereBetween($column, [$from, $to])
            ->when($siteId && Schema::hasColumn($table, 'site_id'), fn ($q) => $q->where('site_id', $siteId))
            ->count();
    }

    private static function rate(int $conversions, int $uniques): float
    {
        return $uniques > 0 ? round($conversions / $uniques * 100, 2) : 0.0;
    }
}
