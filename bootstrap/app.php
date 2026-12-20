<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\ApplyRedirects;
use App\Http\Middleware\AuthenticateApiToken;
use App\Http\Middleware\EnsureCommerceMode;
use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\MaintenanceMode;
use App\Http\Middleware\EnsureTwoFactor;
use App\Http\Middleware\GuestPageCache;
use App\Http\Middleware\ResolveSite;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SetLocaleFromPrefix;
use App\Http\Middleware\TrackPageView;
use App\Http\Middleware\SecurityHeaders;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [ResolveSite::class, SetLocale::class, SetLocaleFromPrefix::class, MaintenanceMode::class, ApplyRedirects::class, SecurityHeaders::class, GuestPageCache::class, TrackPageView::class]);
        $middleware->api(prepend: [ResolveSite::class]);
        $middleware->alias([
            'module' => EnsureModuleEnabled::class,
            'commerce' => EnsureCommerceMode::class,
            'api.token' => AuthenticateApiToken::class,
            'two-factor' => EnsureTwoFactor::class,
        ]);
        // Guests hitting customer pages go to the shop login, not /admin.
        $middleware->redirectGuestsTo(fn ($request) => match (true) {
            $request->is('admin', 'admin/*') => url('/admin/login'),
            $request->is('account/*') => route('account.login'),
            default => route('home'),
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
