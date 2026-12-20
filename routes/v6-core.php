<?php

use App\Support\Pwa;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Arman v6 core routes (section A) — NOT auto-loaded
|--------------------------------------------------------------------------
| Coordinator integration in routes/web.php, BEFORE the v5-commerce
| fallback require (and ideally before the showcase catch-all):
|
|     require __DIR__.'/v6-core.php';
|
| Also add to the front layout <head> (coordinator, layout is outside
| section A ownership):
|
|     @if(\App\Support\Pwa::enabled())
|         <link rel="manifest" href="/manifest.webmanifest">
|         <meta name="theme-color" content="{{ \App\Support\Pwa::manifest()['theme_color'] }}">
|         <script src="/pwa-register.js" defer></script>
|     @endif
|
| When PWA is disabled these routes 404, and pwa-register.js unregisters
| any previously installed service worker.
*/

Route::get('/manifest.webmanifest', function () {
    abort_unless(Pwa::enabled(), 404);
    return response()->json(Pwa::manifest(), 200, [
        'Content-Type' => 'application/manifest+json; charset=UTF-8',
        'Cache-Control' => 'public, max-age=3600',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
})->name('pwa.manifest');

Route::get('/sw.js', function () {
    abort_unless(Pwa::enabled(), 404);
    return response(Pwa::serviceWorker(), 200, [
        'Content-Type' => 'application/javascript; charset=UTF-8',
        'Cache-Control' => 'no-cache',
        'Service-Worker-Allowed' => '/',
    ]);
})->name('pwa.service-worker');

Route::get('/offline', function () {
    abort_unless(Pwa::enabled(), 404);
    return response()->view('front.errors.offline', [
        'siteName' => Pwa::manifest()['name'],
    ])->header('Cache-Control', 'public, max-age=3600');
})->name('pwa.offline');
