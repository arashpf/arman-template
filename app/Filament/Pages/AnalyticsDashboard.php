<?php
namespace App\Filament\Pages;

use App\Services\AnalyticsReport;
use App\Support\CurrentSite;
use App\Support\GrowthModules;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/**
 * Privacy-first analytics dashboard: views, daily unique visitors (rotating
 * hash, no raw IP / no tracking cookie), top pages, referrer hosts, devices
 * and form/lead/order conversion rates. CSV export via admin.exports.analytics.
 */
class AnalyticsDashboard extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationLabel = 'آنالیتیکس داخلی';
    protected static ?string $title = 'آنالیتیکس داخلی (حریم‌خصوصی‌محور)';
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    protected static ?int $navigationSort = 45;
    protected string $view = 'filament.pages.analytics-dashboard';

    public int $days = 30;

    public static function canAccess(): bool
    {
        return Auth::user()?->hasRole('admin', 'editor', 'shop_manager') === true
            && GrowthModules::enabled('analytics');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->days = max(1, min(365, (int) request('days', 30)));
    }

    public function getViewData(): array
    {
        $from = now()->subDays($this->days - 1)->startOfDay();
        $to = now()->endOfDay();
        $siteId = CurrentSite::id();
        $daily = AnalyticsReport::daily($from, $to, $siteId);
        $max = max(1, ...array_map(fn ($r) => $r['views'], $daily ?: [['views' => 0]]));

        return [
            'days' => $this->days,
            'summary' => AnalyticsReport::summary($from, $to, $siteId),
            'daily' => $daily,
            'maxViews' => $max,
            'topPages' => AnalyticsReport::topPages($from, $to, $siteId, 15),
            'topSources' => AnalyticsReport::topSources($from, $to, $siteId, 15),
            'devices' => AnalyticsReport::devices($from, $to, $siteId),
            'exportUrl' => Route::has('admin.exports.analytics')
                ? route('admin.exports.analytics', ['days' => $this->days])
                : url('/admin/exports/analytics?days='.$this->days),
        ];
    }
}
