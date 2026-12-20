<?php
namespace App\Filament\Widgets;
use App\Filament\Widgets\Concerns\HidesByPreference;
use App\Services\Commerce\LowStockService;
use App\Support\Persian;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;
use Throwable;

/** Low-stock alert widget (v5): counts at/under threshold + out of stock. */
class LowStockWidget extends StatsOverviewWidget
{
    use HidesByPreference;
    protected static ?int $sort = 3;
    protected ?string $heading = 'هشدار موجودی';
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        if (static::hiddenByPreference()) return false;
        $user = Auth::user();
        if (!$user) return false;
        $allowed = method_exists($user, 'hasRole')
            ? $user->hasRole('admin', 'shop_manager')
            : $user->isAdmin() === true;
        return $allowed && LowStockService::available();
    }

    protected function getStats(): array
    {
        try {
            $summary = LowStockService::summary();
        } catch (Throwable) {
            return [Stat::make('موجودی', '—')->description('در دسترس نیست')];
        }
        return [
            Stat::make('کم‌موجود', Persian::digits($summary['low']).' محصول')
                ->description('موجودی در حد آستانه ('.Persian::digits($summary['threshold']).') یا کمتر')
                ->icon('heroicon-o-exclamation-triangle')
                ->color($summary['low'] > 0 ? 'warning' : 'success'),
            Stat::make('ناموجود', Persian::digits($summary['out']).' محصول')
                ->description('موجودی صفر یا کمتر')
                ->icon('heroicon-o-x-circle')
                ->color($summary['out'] > 0 ? 'danger' : 'success'),
            Stat::make('گزینه‌های کم‌موجود', Persian::digits($summary['variants_low']).' گزینه')
                ->description('واریانت‌های فعال در حد آستانه یا کمتر')
                ->icon('heroicon-o-squares-2x2')
                ->color($summary['variants_low'] > 0 ? 'warning' : 'success'),
        ];
    }
}
