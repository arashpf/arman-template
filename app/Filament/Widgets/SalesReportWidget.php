<?php
namespace App\Filament\Widgets;
use App\Filament\Widgets\Concerns\HidesByPreference;
use App\Services\Commerce\SalesReport;
use App\Support\CurrentSite;
use App\Support\Persian;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Sales report widget (v5): revenue today/month, average order value,
 * approximate payment conversion and the current best seller.
 * Complements SalesOverviewWidget with the SalesReport service numbers.
 */
class SalesReportWidget extends StatsOverviewWidget
{
    use HidesByPreference;
    protected static ?int $sort = 2;
    protected ?string $heading = 'گزارش فروش (۳۰ روز اخیر)';
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        if (static::hiddenByPreference()) return false;
        $user = Auth::user();
        if (!$user) return false;
        $allowed = method_exists($user, 'hasRole')
            ? $user->hasRole('admin', 'shop_manager')
            : $user->isAdmin() === true;
        if (!$allowed) return false;
        try {
            return Schema::hasTable('orders');
        } catch (Throwable) {
            return false;
        }
    }

    protected function getStats(): array
    {
        try {
            $report = SalesReport::summary(30, CurrentSite::id());
        } catch (Throwable) {
            return [Stat::make('گزارش فروش', '—')->description('در دسترس نیست')];
        }
        $top = $report['top_products'][0] ?? null;
        $conversion = $report['payment_conversion_percent'];
        return [
            Stat::make('فروش امروز', Persian::price($report['revenue_today']))
                ->description(Persian::digits($report['orders_today']).' سفارش امروز')
                ->icon('heroicon-o-banknotes'),
            Stat::make('فروش این ماه', Persian::price($report['revenue_month']))
                ->description('۳۰ روز اخیر: '.Persian::price($report['revenue_period']))
                ->icon('heroicon-o-chart-bar'),
            Stat::make('میانگین ارزش سفارش', Persian::price($report['average_order_value']))
                ->description(Persian::digits($report['paid_orders_period']).' سفارش پرداخت‌شده از '
                    .Persian::digits($report['orders_period']).' سفارش')
                ->icon('heroicon-o-shopping-bag'),
            Stat::make('نرخ تبدیل پرداخت (تقریبی)',
                $conversion === null ? '—' : Persian::digits($conversion).'٪')
                ->description($top
                    ? 'پرفروش‌ترین: '.$top['title'].' ('.Persian::digits($top['quantity']).' عدد)'
                    : 'هنوز فروشی ثبت نشده است')
                ->icon('heroicon-o-arrow-trending-up')
                ->color($conversion !== null && $conversion >= 50 ? 'success' : 'warning'),
        ];
    }
}
