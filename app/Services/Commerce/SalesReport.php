<?php
namespace App\Services\Commerce;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Sales & customer report (v5): revenue today/this month/last N days,
 * best sellers, top customers and approximate conversion rates.
 * Revenue = SUM(paid_amount) (money actually received), falling back to
 * SUM(total) on installs without paid_amount. Conversion is approximate
 * by design: payment conversion = paid orders / all orders; lead
 * conversion = orders / leads in the same window (when leads exist).
 * Every query is guarded for pre-migration installs.
 */
class SalesReport
{
    /** @return array<string,mixed> */
    public static function summary(int $days = 30, ?int $siteId = null): array
    {
        $days = max(1, min(366, $days));
        $empty = [
            'days' => $days, 'revenue_today' => 0, 'revenue_month' => 0,
            'revenue_period' => 0, 'orders_today' => 0, 'orders_period' => 0,
            'paid_orders_period' => 0, 'average_order_value' => 0,
            'payment_conversion_percent' => null, 'lead_conversion_percent' => null,
            'top_products' => [], 'top_customers' => [], 'daily' => [],
            'dynamic_savings_period' => 0, 'dynamic_lines_period' => 0,
        ];
        try {
            if (!Schema::hasTable('orders')) return $empty;
        } catch (Throwable) {
            return $empty;
        }

        $revenueColumn = self::hasColumn('paid_amount') ? 'paid_amount' : 'total';
        $from = now()->subDays($days - 1)->startOfDay();

        $base = fn () => DB::table('orders')
            ->when($siteId !== null && self::hasColumn('site_id'),
                fn ($q) => $q->where('site_id', $siteId));

        $ordersPeriod = (int) $base()->where('created_at', '>=', $from)->count();
        $paidPeriod = (int) $base()->where('created_at', '>=', $from)
            ->where(fn ($q) => $q->whereNotNull('paid_at')
                ->when($revenueColumn === 'paid_amount', fn ($w) => $w->orWhere('paid_amount', '>', 0)))
            ->count();
        $revenuePeriod = (int) $base()->where('created_at', '>=', $from)->sum($revenueColumn);

        $leadConversion = null;
        try {
            if (Schema::hasTable('leads')) {
                $leads = (int) DB::table('leads')->where('created_at', '>=', $from)
                    ->when($siteId !== null && Schema::hasColumn('leads', 'site_id'),
                        fn ($q) => $q->where('site_id', $siteId))->count();
                if ($leads > 0) $leadConversion = round($ordersPeriod / $leads * 100, 1);
            }
        } catch (Throwable) {
        }

        return [
            'days' => $days,
            'revenue_today' => (int) $base()->where('created_at', '>=', now()->startOfDay())->sum($revenueColumn),
            'revenue_month' => (int) $base()->where('created_at', '>=', now()->startOfMonth())->sum($revenueColumn),
            'revenue_period' => $revenuePeriod,
            'orders_today' => (int) $base()->whereDate('created_at', now()->toDateString())->count(),
            'orders_period' => $ordersPeriod,
            'paid_orders_period' => $paidPeriod,
            'average_order_value' => $paidPeriod > 0 ? intdiv($revenuePeriod, $paidPeriod) : 0,
            'payment_conversion_percent' => $ordersPeriod > 0
                ? round($paidPeriod / $ordersPeriod * 100, 1) : null,
            'lead_conversion_percent' => $leadConversion,
            'top_products' => self::topProducts(5, $days, $siteId),
            'top_customers' => self::topCustomers(5, $days, $siteId),
            'daily' => self::dailySeries($days, $siteId),
            'dynamic_savings_period' => self::dynamicSavings($days, $siteId)['savings'],
            'dynamic_lines_period' => self::dynamicSavings($days, $siteId)['lines'],
        ];
    }

    /**
     * V8: dynamic-pricing savings actually granted in the window, from the
     * frozen order-item snapshot (adjustment is negative when a rule won).
     * @return array{savings:int,lines:int}
     */
    public static function dynamicSavings(int $days = 30, ?int $siteId = null): array
    {
        try {
            if (!Schema::hasTable('order_items') || !Schema::hasColumn('order_items', 'dynamic_adjustment')) {
                return ['savings' => 0, 'lines' => 0];
            }
            $row = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.created_at', '>=', now()->subDays(max(1, $days) - 1)->startOfDay())
                ->when($siteId !== null && self::hasColumn('site_id'),
                    fn ($q) => $q->where('orders.site_id', $siteId))
                ->where('order_items.dynamic_adjustment', '<', 0)
                ->selectRaw('COUNT(*) as lines')
                ->selectRaw('SUM(-order_items.dynamic_adjustment * order_items.quantity) as savings')
                ->first();
            return ['savings' => (int) ($row->savings ?? 0), 'lines' => (int) ($row->lines ?? 0)];
        } catch (Throwable) {
            return ['savings' => 0, 'lines' => 0];
        }
    }

    /** @return array<int,array{title:string,quantity:int,total:int}> */
    public static function topProducts(int $limit = 5, int $days = 30, ?int $siteId = null): array
    {
        try {
            if (!Schema::hasTable('order_items') || !Schema::hasTable('orders')) return [];
            return DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.created_at', '>=', now()->subDays(max(1, $days) - 1)->startOfDay())
                ->when($siteId !== null && self::hasColumn('site_id'),
                    fn ($q) => $q->where('orders.site_id', $siteId))
                ->select('order_items.title')
                ->selectRaw('SUM(order_items.quantity) as quantity')
                ->selectRaw('SUM(order_items.total) as total')
                ->groupBy('order_items.title')
                ->orderByDesc('quantity')
                ->limit(max(1, $limit))
                ->get()
                ->map(fn ($row) => [
                    'title' => (string) $row->title,
                    'quantity' => (int) $row->quantity,
                    'total' => (int) $row->total,
                ])->all();
        } catch (Throwable) {
            return [];
        }
    }

    /** @return array<int,array{user_id:?int,name:string,email:?string,orders:int,total:int}> */
    public static function topCustomers(int $limit = 5, int $days = 30, ?int $siteId = null): array
    {
        try {
            if (!Schema::hasTable('orders')) return [];
            $revenueColumn = self::hasColumn('paid_amount') ? 'paid_amount' : 'total';
            return DB::table('orders')
                ->where('created_at', '>=', now()->subDays(max(1, $days) - 1)->startOfDay())
                ->when($siteId !== null && self::hasColumn('site_id'),
                    fn ($q) => $q->where('site_id', $siteId))
                ->select('user_id', 'customer_name', 'customer_email')
                ->selectRaw('COUNT(*) as orders_count')
                ->selectRaw("SUM({$revenueColumn}) as total")
                ->groupBy('user_id', 'customer_name', 'customer_email')
                ->orderByDesc('total')
                ->limit(max(1, $limit))
                ->get()
                ->map(fn ($row) => [
                    'user_id' => $row->user_id !== null ? (int) $row->user_id : null,
                    'name' => (string) ($row->customer_name ?: 'مهمان'),
                    'email' => $row->customer_email,
                    'orders' => (int) $row->orders_count,
                    'total' => (int) $row->total,
                ])->all();
        } catch (Throwable) {
            return [];
        }
    }

    /** @return array<int,array{date:string,orders:int,revenue:int}> oldest first, zero-filled */
    public static function dailySeries(int $days = 30, ?int $siteId = null): array
    {
        $days = max(1, min(366, $days));
        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $series[$date] = ['date' => $date, 'orders' => 0, 'revenue' => 0];
        }
        try {
            if (!Schema::hasTable('orders')) return array_values($series);
            $revenueColumn = self::hasColumn('paid_amount') ? 'paid_amount' : 'total';
            $rows = DB::table('orders')
                ->where('created_at', '>=', now()->subDays($days - 1)->startOfDay())
                ->when($siteId !== null && self::hasColumn('site_id'),
                    fn ($q) => $q->where('site_id', $siteId))
                ->selectRaw('DATE(created_at) as day')
                ->selectRaw('COUNT(*) as orders_count')
                ->selectRaw("SUM({$revenueColumn}) as revenue")
                ->groupBy('day')->get();
            foreach ($rows as $row) {
                if (isset($series[$row->day])) {
                    $series[$row->day]['orders'] = (int) $row->orders_count;
                    $series[$row->day]['revenue'] = (int) $row->revenue;
                }
            }
        } catch (Throwable) {
        }
        return array_values($series);
    }

    private static function hasColumn(string $column): bool
    {
        try {
            return Schema::hasColumn('orders', $column);
        } catch (Throwable) {
            return false;
        }
    }
}
