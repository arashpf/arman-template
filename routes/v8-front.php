<?php

use App\Http\Controllers\Front\CourseController;
use App\Http\Controllers\Front\RestaurantController;
use App\Http\Controllers\Front\SearchController;
use App\Http\Controllers\Front\SearchSuggestController;
use App\Http\Controllers\V7\ClinicController;
use App\Http\Controllers\V7\IndustrialController;
use App\Http\Controllers\V7\LearningController;
use App\Http\Controllers\V7\PropertyController;
use App\Http\Middleware\EnsureGrowthModule;
use App\Http\Middleware\SetLocaleFromPrefix;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Arman v8 front routes (section B)
|--------------------------------------------------------------------------
| Loaded from routes/web.php after v7-backend and before the v5-commerce
| 404 fallback. Existing v7 industry URLs are untouched — they now render
| Blade for browsers and keep JSON for API consumers (see
| V7Controller::wantsJson). This file only adds:
|   - detail pages that did not exist (/learning-paths/{slug},
|     /spare-parts/{id}),
|   - saved searches + recommendations for the search layer,
|   - /en mirrors of the industry pages (fa stays unprefixed, forms keep
|     posting to the fa endpoints like the v5 builder mirrors).
*/

// ---- New industry detail pages (module-gated like their lists) ----------
Route::middleware('module:learning_paths')->group(function (): void {
    Route::get('/learning-paths/{slug}', [LearningController::class, 'pathShow'])
        ->name('v8.learning.path-show');
});
Route::middleware('module:industrial_ops')->group(function (): void {
    Route::get('/spare-parts/{id}', [IndustrialController::class, 'sparePartShow'])
        ->whereNumber('id')->name('v8.industrial.spare-part-show');
});

// ---- Search: saved filters (own data) + recommendations ------------------
Route::get('/search/recommendations', [SearchController::class, 'recommendations'])
    ->middleware('throttle:60,1')->name('search.recommendations');
Route::middleware('auth')->group(function (): void {
    Route::post('/search/saved', [SearchController::class, 'storeSaved'])
        ->middleware('throttle:20,1')->name('search.saved.store');
    Route::post('/search/saved/{id}/delete', [SearchController::class, 'destroySaved'])
        ->whereNumber('id')->middleware('throttle:20,1')->name('search.saved.destroy');
});

// ---- English mirrors of industry pages under /en -------------------------
Route::middleware(SetLocaleFromPrefix::class)->prefix('en')->name('en.')->group(function (): void {
    Route::get('/search/suggest', SearchSuggestController::class)
        ->middleware('throttle:60,1')->name('search.suggest');
    Route::middleware('module:real_estate')->group(function (): void {
        Route::get('/properties', [PropertyController::class, 'index'])->name('v7.properties.index');
        Route::get('/properties/{slug}', [PropertyController::class, 'show'])->name('v7.properties.show');
    });
    Route::middleware('module:clinic')->group(function (): void {
        Route::get('/clinic/doctors', [ClinicController::class, 'doctors'])->name('v7.clinic.doctors');
    });
    Route::middleware('module:learning_paths')->group(function (): void {
        Route::get('/learning-paths', [LearningController::class, 'paths'])->name('v7.learning.paths');
        Route::get('/learning-paths/{slug}', [LearningController::class, 'pathShow'])->name('v8.learning.path-show');
        Route::get('/assignments', [LearningController::class, 'assignments'])->name('v7.learning.assignments');
    });
    Route::middleware('module:industrial_ops')->group(function (): void {
        Route::get('/spare-parts', [IndustrialController::class, 'spareParts'])->name('v7.industrial.spare-parts');
        Route::get('/spare-parts/{id}', [IndustrialController::class, 'sparePartShow'])
            ->whereNumber('id')->name('v8.industrial.spare-part-show');
    });
    Route::middleware(EnsureGrowthModule::class.':restaurant')->group(function (): void {
        Route::get('/restaurant', [RestaurantController::class, 'menu'])->name('restaurant.menu');
        Route::get('/restaurant/table/{code}', [RestaurantController::class, 'table'])->name('restaurant.table');
    });
    Route::middleware(EnsureGrowthModule::class.':courses')->group(function (): void {
        Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
        Route::get('/courses/{slug}', [CourseController::class, 'show'])->name('courses.show');
    });
});
