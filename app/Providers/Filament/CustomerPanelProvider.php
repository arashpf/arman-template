<?php
namespace App\Providers\Filament;

use App\Filament\Customer\Pages\CustomerDashboard;
use App\Filament\Customer\Pages\CustomerLogin;
use App\Filament\Customer\Pages\CustomerList;
use App\Filament\Customer\Pages\CustomerReports;
use App\Filament\Customer\Pages\CustomerSettings;
use App\Filament\Resources\ArticleResource\ArticleResource;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Coupons\CouponResource;
use App\Filament\Resources\MediaResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Products\ProductResource;
use App\Http\Middleware\SecurityHeaders;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * v14 limited customer panel (/customer), mixin-style: dashboard stats,
 * orders, products, customers, coupons, content/blog, reports and limited
 * settings — only the customer's own site. No theme/custom-code, no other
 * sites, no advanced modules. Access is gated in User::canAccessPanel()
 * (client site role) and every resource by its site-aware policy.
 */
class CustomerPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        // v15 professional customer theme (brand color, login, dashboard).
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            fn (): View => view('filament.customer.theme'),
        );
        // fix36: verified copy helper (media direct links).
        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            fn (): View => view('filament.partials.copy-helper'),
        );
        return $panel
            ->id('customer')
            ->path('customer')
            ->authGuard('customer') // fix30: separate login from builder admin
            ->login(CustomerLogin::class)
            ->brandName(fn (): string => (string) (\App\Models\Setting::get('site_name') ?: 'پنل مدیریت سایت شما'))
            ->font('Vazirmatn')
            ->colors(['primary' => Color::Orange, 'gray' => Color::Slate])
            ->navigationGroups([
                NavigationGroup::make()->label('پیشخوان'),
                NavigationGroup::make()->label('محصولات و سفارش‌ها'),
                NavigationGroup::make()->label('صفحه‌ها و منوها'),
                NavigationGroup::make()->label('محتوا'),
                NavigationGroup::make()->label('گزارش‌ها'),
                NavigationGroup::make()->label('تنظیمات'),
            ])
            ->resources([
                OrderResource::class,
                ProductResource::class,
                CategoryResource::class,
                CouponResource::class,
                PageResource::class,
                ArticleResource::class,
                MediaResource::class,
            ])
            ->pages([
                CustomerDashboard::class,
                CustomerList::class,
                CustomerReports::class,
                CustomerSettings::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
                SecurityHeaders::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
