<?php
namespace App\Filament\Pages;
use App\Filament\Resources\ArticleResource\ArticleResource;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\MediaResource;
use App\Filament\Resources\Menus\MenuResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Page as SitePage;
use App\Models\Setting;
use App\Services\SiteHealth;
use App\Support\CurrentSite;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Throwable;
/**
 * Project overview: first page inside a site project. Clear action
 * cards + live preview; setup checklist is a small bottom section.
 * Class/route kept for compatibility (site-setup).
 */
class SiteSetup extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-home';
    protected static ?string $navigationLabel = 'نمای کلی پروژه';
    protected static ?string $title = 'نمای کلی پروژه';
    protected static string|\UnitEnum|null $navigationGroup = 'نمای کلی پروژه';
    protected static ?int $navigationSort = 0;
    protected string $view = 'filament.pages.site-setup';
    public static function canAccess(): bool { return Auth::user()?->isAdmin() === true; }
    public function mount(): void { abort_unless(static::canAccess(), 403); }
    protected function getHeaderActions(): array
    {
        return [Action::make('clearCache')->label('پاک‌سازی کش')->icon('heroicon-o-arrow-path')
            ->action(function (): void {
                Artisan::call('cache:clear');
                Artisan::call('view:clear');
                Notification::make()->title('کش پاک شد')->success()->send();
            })];
    }
    public function getViewData(): array
    {
        $site = (session('arman_current_site_id') ? \App\Models\Site::find(session('arman_current_site_id')) : null) ?: CurrentSite::get(); if ($site) CurrentSite::set($site);
        $settings = $site && is_array($site->settings) ? $site->settings : [];
        $theme = (string) ($settings['active_theme'] ?? Setting::get('active_theme', 'corporate'));
        $homePage = null;
        try { $homePage = SitePage::query()->where('is_home', true)->first(); } catch (Throwable) {}
        $checklist = SiteHealth::checklist();
        return [
            'siteName' => $site?->name ?: (string) Setting::get('site_name', 'پروژه فعلی'),
            'domain' => $site?->domain ?: parse_url((string) config('app.url'), PHP_URL_HOST),
            'themeName' => config('themes.'.$theme.'.name', $theme),
            'siteUrl' => url('/'),
            'mobilePreviewPath' => $site ? \App\Support\LocalPreviewSite::previewPath($site) : null,
            'customizerUrl' => Customizer::getUrl(),
            'projectsUrl' => ProjectHome::getUrl(),
            'cards' => [
                ['icon' => '🏠', 'title' => 'ویرایش صفحه اصلی', 'desc' => 'متن‌ها و بخش‌های صفحه اول سایت را عوض کنید', 'url' => $homePage ? PageResource::getUrl('edit', ['record' => $homePage]) : PageResource::getUrl()],
                ['icon' => '📄', 'title' => 'صفحه‌ها', 'desc' => 'صفحه جدید بسازید یا صفحه‌های موجود را ویرایش کنید', 'url' => PageResource::getUrl()],
                ['icon' => '🧭', 'title' => 'منوها', 'desc' => 'منوی بالای سایت و فوتر را مرتب کنید', 'url' => MenuResource::getUrl()],
                ['icon' => '🎨', 'title' => 'قالب و رنگ‌ها', 'desc' => 'قالب، رنگ برند، فونت، هدر و فوتر را شخصی‌سازی کنید', 'url' => Customizer::getUrl()],
                ['icon' => '🛍️', 'title' => 'محصولات', 'desc' => 'محصول و خدمت اضافه، ویرایش یا حذف کنید', 'url' => ProductResource::getUrl()],
                ['icon' => '✍️', 'title' => 'مقالات', 'desc' => 'مقاله و خبر جدید منتشر کنید', 'url' => ArticleResource::getUrl()],
                ['icon' => '🖼️', 'title' => 'رسانه‌ها', 'desc' => 'عکس و فایل آپلود و مدیریت کنید', 'url' => MediaResource::getUrl()],
                ['icon' => '✉️', 'title' => 'پیام‌های تماس', 'desc' => 'پیام‌هایی که از فرم تماس سایت آمده را ببینید', 'url' => ContactMessageResource::getUrl()],
                ['icon' => '⚙️', 'title' => 'تنظیمات سایت', 'desc' => 'نام، لوگو، تلفن، آدرس و شبکه‌های اجتماعی', 'url' => Settings::getUrl()],
                ['icon' => '🔍', 'title' => 'سئو', 'desc' => 'عنوان و توضیح سایت در گوگل را بررسی کنید', 'url' => SeoAnalyzer::getUrl()],
                ['icon' => '🚀', 'title' => 'تحویل به مشتری', 'desc' => 'چک‌لیست نهایی و بسته تحویل سایت', 'url' => DeliveryChecklist::getUrl()],
            ],
            'checklist' => $checklist,
            'done' => collect($checklist)->where('done', true)->count(),
            'total' => count($checklist),
        ];
    }
}
