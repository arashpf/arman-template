<?php
use App\Http\Controllers\Admin\ProductCsvController;
use App\Http\Controllers\Front\GiftCardController;
use App\Http\Controllers\Front\MultilingualSitemapController;
use App\Http\Controllers\Front\NotFoundController;
use App\Http\Controllers\Front\ProductCompareController;
use App\Http\Controllers\Front\ProductDatasheetController;
use Illuminate\Support\Facades\Route;

/**
 * Arman v5 routes (performance / SEO-a11y / advanced commerce).
 *
 * Coordinator integration (see v5-notes-b.md): load this file inside the
 * web middleware group AFTER routes/web.php, e.g. in bootstrap/app.php:
 *
 *   ->withRouting(web: [__DIR__.'/../routes/web.php', __DIR__.'/../routes/v5-commerce.php'], ...)
 *
 * or require it at the end of routes/web.php. It must come last so the
 * fallback 404 does not shadow real routes. Nothing here overrides an
 * existing route name/path: the multilingual sitemap lives at
 * /sitemap-multilingual.xml (point /sitemap.xml to it if desired).
 */

// Multilingual sitemap with hreflang alternates (cached, see controller).
Route::get('/sitemap-multilingual.xml', MultilingualSitemapController::class)
    ->name('sitemap.multilingual');

// Industrial product datasheet (streamed, unpublished products 404).
Route::get('/products/{slug}/datasheet', ProductDatasheetController::class)
    ->name('products.datasheet');

// Session-based product comparison (guests included, no JS required).
Route::get('/compare', [ProductCompareController::class, 'index'])->name('compare.index');
Route::post('/compare/add/{slug}', [ProductCompareController::class, 'add'])
    ->middleware('throttle:30,1')->name('compare.add');
Route::post('/compare/toggle/{slug}', [ProductCompareController::class, 'toggle'])
    ->middleware('throttle:30,1')->name('compare.toggle');
Route::post('/compare/remove/{slug}', [ProductCompareController::class, 'remove'])
    ->middleware('throttle:30,1')->name('compare.remove');
Route::post('/compare/clear', [ProductCompareController::class, 'clear'])
    ->middleware('throttle:30,1')->name('compare.clear');

// Gift-card balance check for checkout (read-only, heavily throttled).
Route::post('/gift-card/check', [GiftCardController::class, 'check'])
    ->middleware('throttle:10,1')->name('gift-card.check');

// Admin product/inventory CSV (admin/shop-manager re-checked in controller).
Route::middleware('auth')->group(function (): void {
    Route::get('/admin/products/csv/export', [ProductCsvController::class, 'export'])
        ->name('admin.products.csv.export');
    Route::post('/admin/products/csv/import', [ProductCsvController::class, 'importProducts'])
        ->middleware('throttle:10,1')->name('admin.products.csv.import');
    Route::post('/admin/products/csv/import-inventory', [ProductCsvController::class, 'importInventory'])
        ->middleware('throttle:10,1')->name('admin.products.csv.import-inventory');
});

// Accessible Persian 404 for everything else. Keep this LAST.
Route::fallback(NotFoundController::class);
