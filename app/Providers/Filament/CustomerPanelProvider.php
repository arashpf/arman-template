<?php
namespace App\Providers\Filament;

use App\Filament\Customer\Pages\CustomerActivity;
use App\Filament\Customer\Pages\CustomerAddresses;
use App\Filament\Customer\Pages\CustomerComments;
use App\Filament\Customer\Pages\CustomerContent;
use App\Filament\Customer\Pages\CustomerCustomerReport;
use App\Filament\Customer\Pages\CustomerHelp;
use App\Filament\Customer\Pages\CustomerInvoiceSettings;
use App\Filament\Customer\Pages\CustomerInvoices;
use App\Filament\Customer\Pages\CustomerPayments;
use App\Filament\Customer\Pages\CustomerProductImport;
use App\Filament\Customer\Pages\CustomerProductReport;
use App\Filament\Customer\Pages\CustomerRefunds;
use App\Filament\Customer\Pages\CustomerTransactions;
use App\Filament\Customer\Pages\CustomerDashboard;
use App\Filament\Customer\Pages\CustomerLogin;
use App\Filament\Customer\Pages\CustomerList;
use App\Filament\Customer\Pages\CustomerReports;
use App\Filament\Customer\Pages\CustomerSettings;
use App\Filament\Resources\AbandonedCarts\AbandonedCartResource;
use App\Filament\Resources\ArticleResource\ArticleResource;
use App\Filament\Resources\Comments\CommentResource;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\UserSubscriptions\UserSubscriptionResource;
use App\Filament\Resources\WalletTransactions\WalletTransactionResource;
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
                // v19: exact PDF menu groups/order.
                NavigationGroup::make()->label('پیشخوان'),
                NavigationGroup::make()->label('سفارش‌ها'),
                NavigationGroup::make()->label('محصولات'),
                NavigationGroup::make()->label('مشتریان'),
                NavigationGroup::make()->label('افزایش فروش'),
                NavigationGroup::make()->label('محتوا'),
                NavigationGroup::make()->label('مالی'),
                NavigationGroup::make()->label('گزارش‌ها'),
                NavigationGroup::make()->label('راهنما'),
                NavigationGroup::make()->label('پشتیبانی'),
                NavigationGroup::make()->label('تنظیمات'),
                NavigationGroup::make()->label('فعالیت‌ها'),
            ])
            ->resources([
                OrderResource::class,
                AbandonedCartResource::class,
                ProductResource::class,
                CategoryResource::class,
                CommentResource::class,
                CouponResource::class,
                PageResource::class,
                ArticleResource::class,
                MediaResource::class, // reachable, hidden from PDF menu
                UserSubscriptionResource::class,
                WalletTransactionResource::class,
                ContactMessageResource::class,
            ])
            ->pages([
                CustomerDashboard::class,
                CustomerPayments::class,
                CustomerProductImport::class,
                CustomerList::class,
                CustomerAddresses::class,
                CustomerRefunds::class,
                CustomerComments::class,
                CustomerContent::class, // builder-optional, default off (v19)
                CustomerInvoices::class,
                CustomerTransactions::class,
                CustomerInvoiceSettings::class,
                CustomerReports::class,
                CustomerProductReport::class,
                CustomerCustomerReport::class,
                CustomerHelp::class,
                CustomerSettings::class,
                CustomerActivity::class,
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
