<?php
namespace App\Filament\Widgets;
use App\Filament\Widgets\Concerns\HidesByPreference;
use App\Services\Performance\PerformanceHealth;
use App\Support\Persian;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * Performance health at a glance (v5): cache store, queue backlog,
 * upload volume and content counts. Admin-only, cheap queries only
 * (see PerformanceHealth). Auto-discovered by the panel provider.
 */
class PerformanceHealthWidget extends StatsOverviewWidget
{
    use HidesByPreference;
    protected static ?int $sort = 8;
    protected ?string $heading = 'سلامت عملکرد';
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        if (static::hiddenByPreference()) return false;
        return Auth::user()?->isAdmin() === true;
    }

    protected function getStats(): array
    {
        try {
            $snapshot = PerformanceHealth::snapshot();
        } catch (Throwable) {
            return [Stat::make('سلامت عملکرد', '—')->description('در دسترس نیست')];
        }
        $counts = collect($snapshot['counts'])->keyBy('table');
        $content = (int) ($counts['articles']['count'] ?? 0)
            + (int) ($counts['products']['count'] ?? 0)
            + (int) ($counts['pages']['count'] ?? 0);
        $queue = $snapshot['queue'];
        $cache = $snapshot['cache'];

        return [
            Stat::make('کش', $cache['reachable'] ? 'فعال' : 'در دسترس نیست')
                ->description('ذخیره‌ساز: '.$cache['store'])
                ->icon('heroicon-o-bolt')
                ->color($cache['reachable'] ? 'success' : 'danger'),
            Stat::make('صف کارها', $queue['pending'] === null ? '—' : Persian::digits($queue['pending']).' در انتظار')
                ->description('اتصال: '.$queue['connection']
                    .($queue['failed'] ? ' — '.Persian::digits($queue['failed']).' ناموفق' : ''))
                ->icon('heroicon-o-queue-list')
                ->color(($queue['failed'] ?? 0) > 0 ? 'danger' : 'success'),
            Stat::make('حجم آپلودها', $snapshot['uploads']['human'])
                ->description(Persian::digits($snapshot['uploads']['files'] ?? 0).' فایل رسانه')
                ->icon('heroicon-o-photo'),
            Stat::make('محتوا', Persian::digits($content).' رکورد')
                ->description('مقاله + محصول + برگه — سفارش‌ها: '.Persian::digits($counts['orders']['count'] ?? 0))
                ->icon('heroicon-o-document-text'),
        ];
    }
}
