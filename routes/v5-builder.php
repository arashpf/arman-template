<?php
use App\Http\Controllers\Admin\PageBuilderController;
use App\Http\Controllers\Front\ArticleController;
use App\Http\Controllers\Front\ContactController;
use App\Http\Controllers\Front\HomeController;
use App\Http\Controllers\Front\PageController;
use App\Http\Controllers\Front\ProductController;
use App\Http\Controllers\Front\SearchController;
use App\Http\Middleware\SetLocaleFromPrefix;
use Illuminate\Support\Facades\Route;

/**
 * Arman v5 routes — NOT auto-loaded. Coordinator integration in routes/web.php:
 *   require __DIR__.'/v5-builder.php';
 * (at the end of web.php, so existing routes keep priority) and register
 * SetLocaleFromPrefix in the web middleware group AFTER SetLocale
 * (bootstrap/app.php) so fa URLs reset the locale — see v5-notes-a.md.
 */

// ---- Visual page builder (admin-only gate in the controller, CSRF via web group) ----
Route::middleware('auth')->prefix('builder/pages/{page}')->name('builder.')->group(function (): void {
    Route::get('/preview', [PageBuilderController::class, 'preview'])->name('preview');
    Route::post('/reorder', [PageBuilderController::class, 'reorder'])->name('reorder');
    Route::post('/duplicate', [PageBuilderController::class, 'duplicate'])->name('duplicate');
    Route::post('/delete', [PageBuilderController::class, 'delete'])->name('delete');
    Route::post('/toggle-hidden', [PageBuilderController::class, 'toggleHidden'])->name('toggle-hidden');
    Route::post('/update-text', [PageBuilderController::class, 'updateText'])->name('update-text');
    Route::post('/update-style', [PageBuilderController::class, 'updateStyle'])->name('update-style');
});

// ---- English mirror of the main public pages under /en (fa = no prefix) ----
// Explicit mirror routes instead of a catch-all: no conflict with existing
// routes, no /en/admin or /en/checkout surprises. Extend by copying a line
// here (and only GET pages; forms keep posting to the fa endpoints, which
// read the locale from the session SetLocaleFromPrefix stores).
Route::middleware(SetLocaleFromPrefix::class)->prefix('en')->name('en.')->group(function (): void {
    Route::get('/', HomeController::class)->name('home');
    Route::middleware('module:blog')->group(function (): void {
        Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index');
        Route::get('/articles/{slug}', [ArticleController::class, 'show'])->name('articles.show');
    });
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');
    Route::get('/page/{slug}', [PageController::class, 'show'])->name('pages.show');
    Route::get('/search', SearchController::class)->name('search');
    Route::get('/contact', [ContactController::class, 'create'])->name('contact.create');
});
