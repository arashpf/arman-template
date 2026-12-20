<?php

use App\Http\Controllers\Admin\WordPressImportController;
use App\Http\Controllers\Front\CampaignTrackingController;
use App\Http\Controllers\Front\RestaurantController;
use App\Http\Controllers\Front\SearchSuggestController;
use App\Http\Middleware\EnsureGrowthModule;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Arman v6 commerce routes (section B)
|--------------------------------------------------------------------------
| Coordinator integration: load this file inside the web group AFTER
| routes/web.php and routes/v5-growth.php, e.g. in bootstrap/app.php:
|     ->withRouting(web: [
|         __DIR__.'/../routes/web.php',
|         __DIR__.'/../routes/v5-growth.php',
|         __DIR__.'/../routes/v6-commerce.php',
|     ], ...)
| or `require __DIR__.'/v6-commerce.php';` at the end of routes/web.php.
| No existing route name/path is overridden. Also schedule loyalty
| expiry in routes/console.php:
|     Schedule::command('arman:loyalty-expire')->dailyAt('03:45');
*/

Route::get('/search/suggest', SearchSuggestController::class)
    ->middleware('throttle:60,1')->name('search.suggest');

// Campaign open/click stats (signed anonymous token, no IP stored).
Route::get('/campaign/open/{token}', [CampaignTrackingController::class, 'open'])
    ->middleware('throttle:120,1')->name('campaign.open');
Route::get('/campaign/click/{token}', [CampaignTrackingController::class, 'click'])
    ->middleware('throttle:120,1')->name('campaign.click');

// Restaurant table payment + printable QR.
Route::middleware(EnsureGrowthModule::class.':restaurant')->group(function (): void {
    Route::post('/restaurant/order/{number}/pay', [RestaurantController::class, 'pay'])
        ->middleware('throttle:20,1')->name('restaurant.order.pay');
    Route::post('/restaurant/order/{number}/receipt', [RestaurantController::class, 'uploadReceipt'])
        ->middleware('throttle:10,1')->name('restaurant.order.receipt');
    Route::get('/restaurant/table/{code}/qr.svg', [RestaurantController::class, 'tableQr'])
        ->middleware('auth')->name('restaurant.table.qr');
});

// WordPress importer (admin-only check also inside the controller).
Route::middleware(['auth', 'throttle:10,1'])->group(function (): void {
    Route::get('/admin/wordpress-import', [WordPressImportController::class, 'create'])
        ->name('admin.wordpress-import.create');
    Route::post('/admin/wordpress-import', [WordPressImportController::class, 'store'])
        ->name('admin.wordpress-import.store');
});
