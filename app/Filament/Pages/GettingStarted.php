<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * راهنمای گام‌به‌گام ساخت اولین سایت (v8): چک‌لیست زنده بر اساس وضعیت
 * واقعی سایت؛ هر گام لینک مستقیم به همان بخش پنل دارد و گام بعدی
 * برجسته می‌شود. فقط خواندنی و گاردشده تا قبل از مایگریشن هم نشکند.
 */
class GettingStarted extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rocket-launch';

    protected static ?string $navigationLabel = 'راهنمای ساخت اولین سایت';

    protected static ?string $title = 'ساخت اولین سایت، گام‌به‌گام';

    protected static string|\UnitEnum|null $navigationGroup = 'نمای کلی پروژه';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }

    protected static ?int $navigationSort = 0;

    protected string $view = 'filament.pages.getting-started';

    public static function canAccess(): bool
    {
        return Auth::user()?->isAdmin() === true;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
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
            [
                'title' => 'ساخت سایت را شروع کنید: قالب و نوع سایت',
                'text' => 'در ویزارد راه‌اندازی، اول قالب‌ها را با پیش‌نمایش ببینید و انتخاب کنید، بعد نوع سایت (صنعتی، فروشگاهی، پزشکی و…) و نام مشتری را وارد کنید؛ برگه، منو و تنظیمات خودکار ساخته می‌شوند.',
                'done' => $setting('site_profile') !== '',
                'url' => ClientSiteWizard::getUrl(),
                'action' => 'شروع ساخت سایت (ویزارد)',
            ],
            [
                'title' => 'نام، لوگو و رنگ برند را بگذارید',
                'text' => 'در شخصی‌ساز قالب را از کتابخانه انتخاب کنید، پیش‌نمایش تصویری را ببینید و رنگ اصلی را تنظیم کنید.',
                'done' => $setting('site_name') !== '' && $setting('active_theme') !== '',
                'url' => Customizer::getUrl(),
                'action' => 'رفتن به شخصی‌ساز',
            ],
            [
                'title' => 'اطلاعات تماس را کامل کنید',
                'text' => 'تلفن، ایمیل و آدرس در هدر، فوتر و صفحه تماس دیده می‌شوند و برای سئو محلی مهم‌اند.',
                'done' => $setting('phone') !== '' || $setting('email') !== '',
                'url' => SiteSetup::getUrl(),
                'action' => 'تکمیل اطلاعات سایت',
            ],
            [
                'title' => 'ماژول‌های لازم را روشن کنید',
                'text' => 'فروشگاه، وبلاگ، رزرو، املاک، کلینیک یا مسیر یادگیری؛ فقط همان‌هایی که لازم دارید.',
                'done' => $setting('enabled_modules') !== '',
                'url' => Modules::getUrl(),
                'action' => 'مدیریت ماژول‌ها',
            ],
            [
                'title' => 'اولین برگه را با صفحه‌ساز بسازید',
                'text' => 'از الگوهای آماده شروع کنید؛ بلوک‌ها را بچینید و متن و عکس خودتان را بگذارید.',
                'done' => $count('pages') > 0,
                'url' => url('/admin/pages/create'),
                'action' => 'ساخت برگه',
            ],
            [
                'title' => 'اولین محصول، خدمت یا آگهی را ثبت کنید',
                'text' => 'محصول فروشگاهی، خدمت، ملک، پزشک یا دوره؛ هرچه کسب‌وکارتان می‌فروشد یا ارائه می‌دهد.',
                'done' => $count('products') > 0 || $count('properties') > 0
                    || $count('doctors') > 0 || $count('courses') > 0,
                'url' => url('/admin/products/create'),
                'action' => 'ثبت اولین مورد',
            ],
            [
                'title' => 'سایت را ببینید و منتشر کنید',
                'text' => 'صفحه اصلی و یک صفحه داخلی را در موبایل و دسکتاپ چک کنید؛ عنوان و توضیح سئو را کامل کنید.',
                'done' => $setting('meta_description') !== '',
                'url' => url('/'),
                'action' => 'مشاهده سایت',
            ],
        ];

        $doneCount = count(array_filter($steps, fn ($s) => $s['done']));
        $nextIndex = null;
        foreach ($steps as $i => $step) {
            if (!$step['done']) {
                $nextIndex = $i;
                break;
            }
        }

        return [
            'steps' => $steps,
            'doneCount' => $doneCount,
            'totalCount' => count($steps),
            'percent' => (int) round($doneCount * 100 / max(1, count($steps))),
            'nextIndex' => $nextIndex,
            'themes' => collect(config('themes', []))->except('palettes'),
            'activeTheme' => $setting('active_theme'),
        ];
    }
}
