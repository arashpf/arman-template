<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\AdminNotifications;
use App\Filament\Pages\Customizer;
use App\Filament\Pages\Modules;
use App\Filament\Pages\SiteSetup;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

/**
 * جستجو و دستور سریع پنل + تنظیم نمایش ویجت‌ها (v7).
 * فیلتر و کوکی ترجیح ویجت‌ها با JS وانیل در ویو انجام می‌شود؛
 * این ویجت خودش هرگز مخفی نمی‌شود تا راه برگشت همیشه باشد.
 */
class QuickActionsWidget extends Widget
{
    protected static ?int $sort = -1;
    protected int|string|array $columnSpan = 'full';
    protected string $view = 'filament.widgets.quick-actions';

    public static function canView(): bool
    {
        return Auth::user() !== null;
    }

    protected function getViewData(): array
    {
        $actions = [
            ['label' => 'برگه جدید (صفحه‌ساز)', 'url' => url('/admin/pages/create'), 'keywords' => 'page برگه صفحه ساز'],
            ['label' => 'محصول جدید', 'url' => url('/admin/products/create'), 'keywords' => 'product محصول کالا کاتالوگ'],
            ['label' => 'مقاله جدید', 'url' => url('/admin/articles/create'), 'keywords' => 'article مقاله وبلاگ'],
            ['label' => 'سفارش‌ها', 'url' => url('/admin/orders'), 'keywords' => 'order سفارش فروش'],
            ['label' => 'شخصی‌ساز قالب و برند', 'url' => Customizer::getUrl(), 'keywords' => 'theme قالب رنگ لوگو گرافیک'],
            ['label' => 'ماژول‌ها', 'url' => Modules::getUrl(), 'keywords' => 'module ماژول فروشگاه رزرو'],
            ['label' => 'راه‌اندازی سایت', 'url' => SiteSetup::getUrl(), 'keywords' => 'setup تنظیمات راه اندازی'],
            ['label' => 'اعلان‌های پنل', 'url' => AdminNotifications::getUrl(), 'keywords' => 'notification اعلان سفارش لید'],
            ['label' => 'مشاهده سایت', 'url' => url('/'), 'keywords' => 'site سایت پیش نمایش'],
        ];

        $widgets = [
            'SetupGuideWidget' => 'راهنمای راه‌اندازی',
            'SalesOverviewWidget' => 'فروش و سفارش‌ها',
            'SalesReportWidget' => 'گزارش فروش',
            'TopProductsWidget' => 'پرفروش‌ترین‌ها',
            'LowStockWidget' => 'هشدار موجودی',
            'PerformanceHealthWidget' => 'سلامت عملکرد',
        ];

        return ['actions' => $actions, 'widgets' => $widgets];
    }
}
