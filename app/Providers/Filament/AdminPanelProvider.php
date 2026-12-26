<?php

namespace App\Providers\Filament;

use App\Http\Middleware\EnsureTwoFactor;
use App\Http\Middleware\SecurityHeaders;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Filament\Pages\ProjectHome;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        // V8: panel-wide keyboard shortcuts (vanilla JS, no React).
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            fn (): View => view('filament.partials.panel-theme'),
        );
        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            fn (): View => view('filament.partials.keyboard-shortcuts'),
        );
        // fix36: verified copy helper (media direct links).
        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            fn (): View => view('filament.partials.copy-helper'),
        );

        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('وب‌فورج | استودیو ساخت سایت')
            // fix115: user WF logo (transparent PNG) in sidebar + login, favicon too.
            ->brandLogo(fn (): HtmlString => new HtmlString(
                '<span class="wf-brand-lockup"><img src="'.asset('images/webforge-logo.png').'" alt="وب‌فورج"><span>وب‌فورج<small>استودیو ساخت سایت حرفه‌ای</small></span></span>'
            ))
            ->brandLogoHeight('2.9rem')
            ->favicon(asset('images/webforge-favicon.png'))
            ->font('Vazirmatn')
            // fix53: design zoom lock in the builder sidebar tools;
            // same localStorage key as the front-site control. Panel-
            // scoped hook: builder only, never the customer panel, and
            // filament/partials is excluded from the customer zip.
            ->renderHook(
                PanelsRenderHook::SIDEBAR_FOOTER,
                fn (): View => view('filament.partials.builder-zoom-lock-panel'),
            )
            ->databaseNotifications()
            ->colors([
                'primary' => Color::Orange,
                'gray' => Color::Slate,
            ])
            // v17: clean builder menu — only the site-building flow stays
            // visible; secondary tools live collapsed under «پیشرفته» and
            // niche module screens are hidden from navigation entirely
            // (their routes still work, nothing was deleted).
            ->navigationGroups([
                NavigationGroup::make()->label('نمای کلی پروژه'),
                NavigationGroup::make()->label('قالب و ظاهر'),
                NavigationGroup::make()->label('صفحه‌ها و منوها'),
                NavigationGroup::make()->label('محصولات و سفارش‌ها'),
                NavigationGroup::make()->label('محتوا و سئو'),
                NavigationGroup::make()->label('تنظیمات'),
                NavigationGroup::make()->label('تحویل و انتشار'),
                NavigationGroup::make()->label('پیشرفته')->collapsed(),
            ])
            // v12: customizer sub-menu — each button opens only its section.
            // fix-43: «صفحه اصلی» also lives here and jumps straight to
            // the home custom-code field in «کدهای سفارشی» (kept as-is).
            ->navigationItems(array_merge(
                collect(\App\Filament\Pages\Customizer::SECTIONS)->map(fn ($label, $key) =>
                    NavigationItem::make('↳ '.$label)->group('قالب و ظاهر')->sort(3)
                        ->url(fn (): string => \App\Filament\Pages\Customizer::getUrl().'?section='.$key)
                        ->isActiveWhen(fn (): bool => request()->is('admin/customizer') && request()->query('section', 'general') === $key)
                )->all(),
                [
                    NavigationItem::make('↳ صفحه اصلی')->group('قالب و ظاهر')->sort(3)
                        ->url(fn (): string => \App\Filament\Pages\CustomCodes::getUrl().'?section=home#home-custom-code')
                        ->isActiveWhen(fn (): bool => request()->is('admin/custom-codes') && request()->query('section') === 'home'),
                ],
            ))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                ProjectHome::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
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
            ->authMiddleware([
                Authenticate::class,
                EnsureTwoFactor::class,
            ]);
    }
}
