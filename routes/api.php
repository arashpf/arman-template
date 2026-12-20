<?php
use App\Http\Controllers\Api\ContentApiController;
use Illuminate\Support\Facades\Route;

// Public read API (published content only).
Route::middleware('module:api')->group(function (): void {
    Route::get('/articles', [ContentApiController::class, 'articles']);
    Route::get('/articles/{slug}', [ContentApiController::class, 'article']);
    Route::get('/products', [ContentApiController::class, 'products']);
    Route::get('/products/{slug}', [ContentApiController::class, 'product']);
    Route::get('/pages', [ContentApiController::class, 'pages']);

    // Write API: Bearer token issued with `php artisan arman:api-token`.
    Route::middleware(['api.token:write', 'throttle:60,1'])->group(function (): void {
        Route::post('/articles', [ContentApiController::class, 'storeArticle']);
        Route::post('/products', [ContentApiController::class, 'storeProduct']);
        Route::post('/pages', [ContentApiController::class, 'storePage']);
    });
});
