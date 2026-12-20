<?php
namespace App\Filament\Widgets;
use App\Filament\Widgets\Concerns\HidesByPreference;
use App\Support\Persian;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Sales snapshot for admin/shop manager: received today/this month,
 * orders waiting for action, and overdue installment balance.
 * Every query is guarded so the dashboard never breaks before the
 * commerce migrations have landed.
 */
class SalesOverviewWidget extends StatsOverviewWidget
{
    use HidesByPreference;
    protected static ?int $sort = 1;
    protected ?string $heading = 'فروش و سفارش‌ها';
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
        $stats = [];
        try {
            $hasPaidAmount = Schema::hasColumn('orders', 'paid_amount');
            $received = fn ($from) => (int) DB::table('orders')
                ->where('created_at', '>=', $from)
                ->sum($hasPaidAmount ? 'paid_amount' : 'total');

            $ordersToday = (int) DB::table('orders')->whereDate('created_at', now()->toDateString())->count();
            $stats[] = Stat::make('دریافتی امروز', Persian::price($received(now()->startOfDay())))
                ->description(Persian::digits($ordersToday).' سفارش ثبت‌شده امروز')
                ->icon('heroicon-o-banknotes');
            $stats[] = Stat::make('دریافتی این ماه', Persian::price($received(now()->startOfMonth())))
                ->description('از ابتدای ماه جاری')
                ->icon('heroicon-o-chart-bar');

            $waiting = (int) DB::table('orders')
                ->whereIn('status', ['pending', 'awaiting_review', 'partially_paid'])->count();
            $stats[] = Stat::make('سفارش در انتظار اقدام', Persian::digits($waiting))
                ->description('در انتظار پرداخت، بررسی رسید یا تسویه مانده')
                ->icon('heroicon-o-clock')
                ->color($waiting > 0 ? 'warning' : 'success');

            if (Schema::hasTable('installments')) {
                $overdue = DB::table('installments')
                    ->whereIn('status', ['pending', 'partial', 'overdue'])
                    ->whereDate('due_date', '<', now()->toDateString());
                $overdueCount = (int) (clone $overdue)->count();
                $overdueBalance = (int) (clone $overdue)
                    ->sum(DB::raw('amount - COALESCE(paid_amount, 0)'));
                $stats[] = Stat::make('اقساط سررسیدگذشته', Persian::digits($overdueCount).' قسط')
                    ->description('مانده: '.Persian::price(max(0, $overdueBalance)))
                    ->icon('heroicon-o-calendar-days')
                    ->color($overdueCount > 0 ? 'danger' : 'success');
            }
        } catch (Throwable) {
            // Dashboard must render even if commerce tables are mid-migration.
            return $stats ?: [Stat::make('فروش', '—')->description('داده فروش هنوز در دسترس نیست')];
        }
        return $stats;
    }
}
