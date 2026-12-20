<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Customizer;
use App\Filament\Pages\Modules;
use App\Filament\Pages\SiteProfile;
use App\Filament\Pages\SiteSetup;
use App\Filament\Widgets\Concerns\HidesByPreference;
use App\Models\Setting;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * راهنمای تعاملی راه‌اندازی (v7): چک‌لیست زنده بر اساس وضعیت واقعی سایت؛
 * هر قدم انجام‌شده خودکار تیک می‌خورد. فقط خواندنی و گاردشده تا داشبورد
 * قبل از مایگریشن‌ها هم نشکند.
 */
class SetupGuideWidget extends Widget
{
    use HidesByPreference;

    protected static ?int $sort = 0;
    protected int|string|array $columnSpan = 'full';
    protected string $view = 'filament.widgets.setup-guide';

    public static function canView(): bool
    {
        return Auth::user()?->isAdmin() === true && !static::hiddenByPreference();
    }

    protected function getViewData(): array
    {
        $count = function (string $table): int {
            try {
                return Schema::hasTable($table) ? (int) DB::table($table)->count() : 0;
            } catch (Throwable) {
                return 0;
            }
        };
        $setting = function (string $key): string {
            try {
                return Schema::hasTable('settings') ? (string) Setting::get($key, '') : '';
            } catch (Throwable) {
                return '';
            }
        };

        $steps = [
            ['label' => 'پروفایل صنعت سایت انتخاب شده', 'done' => $setting('site_profile') !== '', 'url' => SiteProfile::getUrl(), 'hint' => 'صنعتی، فروشگاهی، پزشکی و…'],
            ['label' => 'نام و هویت برند کامل است', 'done' => $setting('site_name') !== '' && $setting('site_logo') !== '', 'url' => Customizer::getUrl(), 'hint' => 'نام سایت + لوگو در شخصی‌ساز'],
            ['label' => 'قالب و رنگ برند تنظیم شده', 'done' => $setting('active_theme') !== '', 'url' => Customizer::getUrl(), 'hint' => 'از کتابخانه قالب انتخاب کنید'],
            ['label' => 'اطلاعات تماس ثبت شده', 'done' => $setting('phone') !== '' || $setting('email') !== '', 'url' => SiteSetup::getUrl(), 'hint' => 'تلفن یا ایمیل برای مشتری'],
            ['label' => 'ماژول‌های لازم روشن‌اند', 'done' => $setting('enabled_modules') !== '', 'url' => Modules::getUrl(), 'hint' => 'فروشگاه، وبلاگ، رزرو و…'],
            ['label' => 'حداقل یک برگه ساخته شده', 'done' => $count('pages') > 0, 'url' => url('/admin/pages/create'), 'hint' => 'با الگوی آماده صفحه‌ساز شروع کنید'],
            ['label' => 'محصول یا خدمت ثبت شده', 'done' => $count('products') > 0, 'url' => url('/admin/products/create'), 'hint' => 'کاتالوگ، فروش یا استعلام'],
        ];
        $done = count(array_filter($steps, fn ($s) => $s['done']));

        return [
            'steps' => $steps,
            'doneCount' => $done,
            'totalCount' => count($steps),
            'percent' => count($steps) ? (int) round($done * 100 / count($steps)) : 100,
        ];
    }
}
