<?php

use App\Http\Controllers\AnalyticsExportController;
use App\Http\Controllers\Front\CalendarBookingController;
use App\Http\Controllers\Front\CampaignUnsubscribeController;
use App\Http\Controllers\Front\ConsultationController;
use App\Http\Controllers\Front\CourseController;
use App\Http\Controllers\Front\RestaurantController;
use App\Http\Middleware\EnsureGrowthModule;
use App\Http\Middleware\TrackPageView;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Arman v5 growth routes (agent C)
|--------------------------------------------------------------------------
| Coordinator integration: require this file from routes/web.php BEFORE the
| catch-all showcase routes (/{section}), e.g.
|     require __DIR__.'/v5-growth.php';
| Module gates use EnsureGrowthModule by class name so no bootstrap alias
| change is needed. TrackPageView is attached here for these pages; append
| it to the web group in bootstrap/app.php to track the whole site.
*/

Route::middleware(TrackPageView::class)->group(function (): void {
    // ---- Courses ----
    Route::middleware(EnsureGrowthModule::class.':courses')->group(function (): void {
        Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
        Route::get('/courses/{slug}', [CourseController::class, 'show'])->name('courses.show');
        Route::post('/courses/{slug}/enroll', [CourseController::class, 'enroll'])
            ->middleware('throttle:10,1')->name('courses.enroll');
        Route::get('/learn/{token}', [CourseController::class, 'learn'])->name('courses.learn');
        Route::get('/learn/{token}/lesson/{lesson}', [CourseController::class, 'lesson'])
            ->whereNumber('lesson')->name('courses.lesson');
        Route::post('/learn/{token}/lesson/{lesson}/complete', [CourseController::class, 'complete'])
            ->whereNumber('lesson')->name('courses.complete');
        Route::post('/learn/{token}/lesson/{lesson}/quiz', [CourseController::class, 'quiz'])
            ->whereNumber('lesson')->middleware('throttle:20,1')->name('courses.quiz');
        Route::get('/learn/{token}/certificate', [CourseController::class, 'certificate'])
            ->name('courses.certificate');
    });

    // ---- Restaurant menu + table ordering ----
    Route::middleware(EnsureGrowthModule::class.':restaurant')->group(function (): void {
        Route::get('/restaurant', [RestaurantController::class, 'menu'])->name('restaurant.menu');
        Route::get('/restaurant/table/{code}', [RestaurantController::class, 'table'])->name('restaurant.table');
        Route::post('/restaurant/order', [RestaurantController::class, 'order'])
            ->middleware('throttle:20,1')->name('restaurant.order');
        Route::get('/restaurant/order/{number}', [RestaurantController::class, 'showOrder'])
            ->name('restaurant.order.show');
    });

    // ---- Calendar booking ----
    Route::middleware(EnsureGrowthModule::class.':calendar_booking')->group(function (): void {
        Route::get('/reserve', [CalendarBookingController::class, 'index'])->name('calendar-booking.index');
        Route::post('/reserve', [CalendarBookingController::class, 'store'])
            ->middleware('throttle:10,1')->name('calendar-booking.store');
        Route::get('/reserve/done/{token}', [CalendarBookingController::class, 'done'])
            ->name('calendar-booking.done');
        Route::post('/reserve/cancel/{token}', [CalendarBookingController::class, 'cancel'])
            ->middleware('throttle:10,1')->name('calendar-booking.cancel');
    });

    // ---- Advanced portfolio + consultation ----
    Route::middleware(EnsureGrowthModule::class.':consultation')->group(function (): void {
        Route::get('/projects', [ConsultationController::class, 'portfolio'])->name('portfolio.advanced');
        Route::get('/consultation', [ConsultationController::class, 'create'])->name('consultation.create');
        Route::post('/consultation', [ConsultationController::class, 'store'])
            ->middleware('throttle:5,1')->name('consultation.store');
    });

    // ---- Campaign unsubscribe (always reachable, even if modules change) ----
    Route::match(['get', 'post'], '/campaign/unsubscribe/{token}', CampaignUnsubscribeController::class)
        ->middleware('throttle:30,1')->name('campaign.unsubscribe');
});

// ---- Admin analytics CSV export ----
Route::middleware(['auth', 'throttle:30,1', \App\Http\Middleware\EnsureSiteAccess::class.':admin,editor,shop_manager'])
    ->get('/admin/exports/analytics', AnalyticsExportController::class)
    ->name('admin.exports.analytics');
