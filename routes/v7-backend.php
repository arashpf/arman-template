<?php

use App\Http\Controllers\V7\ApiV1Controller;
use App\Http\Controllers\V7\ClinicController;
use App\Http\Controllers\V7\CommerceV7Controller;
use App\Http\Controllers\V7\InboundWebhookController;
use App\Http\Controllers\V7\IndustrialController;
use App\Http\Controllers\V7\KitchenController;
use App\Http\Controllers\V7\LearningController;
use App\Http\Controllers\V7\PrivacyExportController;
use App\Http\Controllers\V7\PropertyController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Arman v7 backend routes — NOT auto-loaded
|--------------------------------------------------------------------------
| Coordinator integration (exact): in routes/web.php, BEFORE the
| v5-commerce require (it holds the 404 fallback, keep it last):
|
|     // V7: marketplace/subscriptions/licenses + industry modules + API v1.
|     require __DIR__.'/v7-backend.php';
|
| Nothing needs to change in routes/api.php: the versioned API lives here
| under /api/v1 with CSRF exempted per-route, and the legacy unversioned
| API keeps working untouched. (Alternative: move the /api/v1 group into
| routes/api.php without the 'api' prefix and drop withoutMiddleware.)
|
| Also schedule in routes/console.php:
|     Schedule::command('arman:subscriptions-process')->dailyAt('04:10');
|     Schedule::command('arman:vendor-accrue')->hourly();
|     Schedule::command('arman:security-report')->dailyAt('07:30');
|
| Every group is module-gated (default off) and public forms are
| rate-limited + honeypot-checked in the controllers. Responses are JSON;
| form posts without Accept: application/json redirect back with flash.
*/

// ---- Marketplace ------------------------------------------------------
Route::middleware('module:marketplace')->group(function (): void {
    Route::get('/vendors', [CommerceV7Controller::class, 'vendors'])->name('v7.vendors.index');
    Route::get('/vendors/{slug}/products', [CommerceV7Controller::class, 'vendorProducts'])->name('v7.vendors.products');
    Route::middleware('auth')->group(function (): void {
        Route::get('/account/vendor', [CommerceV7Controller::class, 'myVendor'])->name('v7.vendor.me');
        Route::post('/account/vendor/payouts', [CommerceV7Controller::class, 'requestPayout'])
            ->middleware('throttle:10,1')->name('v7.vendor.payouts.store');
    });
});

// ---- Subscriptions ----------------------------------------------------
Route::middleware('module:subscriptions')->group(function (): void {
    Route::get('/subscription-plans', [CommerceV7Controller::class, 'plans'])->name('v7.plans.index');
    Route::middleware('auth')->group(function (): void {
        Route::post('/account/subscriptions', [CommerceV7Controller::class, 'subscribe'])
            ->middleware('throttle:10,1')->name('v7.subscriptions.store');
        Route::get('/account/subscriptions', [CommerceV7Controller::class, 'mySubscriptions'])->name('v7.subscriptions.index');
        Route::post('/account/subscriptions/{id}/cancel', [CommerceV7Controller::class, 'cancelSubscription'])
            ->whereNumber('id')->name('v7.subscriptions.cancel');
    });
});

// ---- Digital licenses ---------------------------------------------------
Route::middleware('module:digital_licenses')->group(function (): void {
    Route::post('/licenses/activate', [CommerceV7Controller::class, 'activateLicense'])
        ->middleware('throttle:10,1')->withoutMiddleware(VerifyCsrfToken::class)
        ->name('v7.licenses.activate');
    Route::post('/licenses/validate', [CommerceV7Controller::class, 'validateLicense'])
        ->middleware('throttle:30,1')->withoutMiddleware(VerifyCsrfToken::class)
        ->name('v7.licenses.validate');
    Route::get('/account/licenses', [CommerceV7Controller::class, 'myLicenses'])
        ->middleware('auth')->name('v7.licenses.index');
});

// ---- Dynamic pricing + recommendations ----------------------------------
Route::middleware('module:dynamic_pricing')->group(function (): void {
    Route::get('/products/{slug}/price-quote', [CommerceV7Controller::class, 'priceQuote'])
        ->middleware('throttle:60,1')->name('v7.products.price-quote');
    Route::get('/recommendations', [CommerceV7Controller::class, 'recommendations'])
        ->middleware('throttle:60,1')->name('v7.recommendations');
});

// ---- Real estate ---------------------------------------------------------
Route::middleware('module:real_estate')->group(function (): void {
    Route::get('/properties', [PropertyController::class, 'index'])->name('v7.properties.index');
    Route::get('/properties/{slug}', [PropertyController::class, 'show'])->name('v7.properties.show');
    Route::post('/properties/{slug}/viewing', [PropertyController::class, 'storeViewing'])
        ->middleware('throttle:5,1')->name('v7.properties.viewing');
});

// ---- Clinic ---------------------------------------------------------------
Route::middleware('module:clinic')->group(function (): void {
    Route::get('/clinic/doctors', [ClinicController::class, 'doctors'])->name('v7.clinic.doctors');
    Route::post('/clinic/appointments', [ClinicController::class, 'storeAppointment'])
        ->middleware('throttle:5,1')->name('v7.clinic.appointments.store');
    Route::post('/clinic/appointments/cancel/{token}', [ClinicController::class, 'cancelByToken'])
        ->middleware('throttle:10,1')->name('v7.clinic.appointments.cancel-token');
    Route::middleware('auth')->group(function (): void {
        Route::get('/account/clinic-appointments', [ClinicController::class, 'myAppointments'])->name('v7.clinic.my');
        Route::post('/account/clinic-appointments/{id}/cancel', [ClinicController::class, 'cancelMine'])
            ->whereNumber('id')->name('v7.clinic.my.cancel');
    });
});

// ---- Learning paths + assignments -----------------------------------------
Route::middleware('module:learning_paths')->group(function (): void {
    Route::get('/learning-paths', [LearningController::class, 'paths'])->name('v7.learning.paths');
    Route::get('/assignments', [LearningController::class, 'assignments'])->name('v7.learning.assignments');
    Route::middleware('auth')->group(function (): void {
        Route::post('/assignments/{id}/submit', [LearningController::class, 'submit'])
            ->whereNumber('id')->middleware('throttle:10,1')->name('v7.learning.submit');
        Route::get('/account/submissions', [LearningController::class, 'mySubmissions'])->name('v7.learning.my-submissions');
    });
});

// ---- Kitchen display (staff only, policy-checked) --------------------------
Route::middleware(['module:kitchen_display', 'auth'])->group(function (): void {
    Route::get('/kitchen/board', [KitchenController::class, 'board'])
        ->middleware('throttle:120,1')->name('v7.kitchen.board');
    Route::post('/kitchen/tickets/from-table-order/{id}', [KitchenController::class, 'fromTableOrder'])
        ->whereNumber('id')->name('v7.kitchen.from-table-order');
    Route::post('/kitchen/tickets/{id}/transition', [KitchenController::class, 'transition'])
        ->whereNumber('id')->name('v7.kitchen.transition');
});

// ---- Industrial ops ---------------------------------------------------------
Route::middleware('module:industrial_ops')->group(function (): void {
    Route::get('/spare-parts', [IndustrialController::class, 'spareParts'])->name('v7.industrial.spare-parts');
    Route::post('/purchase-requests', [IndustrialController::class, 'storePurchaseRequest'])
        ->middleware('throttle:5,1')->name('v7.industrial.purchase-requests.store');
    Route::middleware('auth')->group(function (): void {
        Route::get('/industrial/warehouses', [IndustrialController::class, 'warehouses'])->name('v7.industrial.warehouses');
        Route::get('/industrial/suppliers', [IndustrialController::class, 'suppliers'])->name('v7.industrial.suppliers');
        Route::post('/industrial/purchase-requests/{id}/transition', [IndustrialController::class, 'transitionPurchase'])
            ->whereNumber('id')->name('v7.industrial.purchase.transition');
        Route::post('/industrial/spare-parts/{id}/adjust-stock', [IndustrialController::class, 'adjustStock'])
            ->whereNumber('id')->name('v7.industrial.spare-parts.adjust');
    });
});

// ---- Inbound webhooks (HMAC, no session/CSRF) --------------------------------
Route::middleware('module:inbound_webhooks')->group(function (): void {
    Route::post('/webhooks/inbound/{slug}', [InboundWebhookController::class, 'receive'])
        ->middleware('throttle:120,1')->withoutMiddleware(VerifyCsrfToken::class)
        ->name('v7.webhooks.inbound');
});

// ---- Privacy export (logged-in customer, own data only) -----------------------
Route::get('/account/privacy-export', [PrivacyExportController::class, 'download'])
    ->middleware(['auth', 'throttle:5,1'])->name('v7.privacy.export');

// ---- Versioned API v1 (legacy routes/api.php untouched) -----------------------
Route::middleware('module:api')->prefix('api/v1')->group(function (): void {
    Route::get('/meta', [ApiV1Controller::class, 'meta'])->name('v7.api.meta');
    Route::get('/products', [ApiV1Controller::class, 'products'])->middleware('throttle:60,1')->name('v7.api.products');
    Route::get('/articles', [ApiV1Controller::class, 'articles'])->middleware('throttle:60,1')->name('v7.api.articles');
    Route::get('/properties', [ApiV1Controller::class, 'properties'])->middleware('throttle:60,1')->name('v7.api.properties');
    Route::get('/subscription-plans', [ApiV1Controller::class, 'plans'])->middleware('throttle:60,1')->name('v7.api.plans');
    // Token + scope endpoints (checked in the controller).
    Route::get('/me', [ApiV1Controller::class, 'me'])->middleware('throttle:60,1')
        ->withoutMiddleware(VerifyCsrfToken::class)->name('v7.api.me');
    Route::get('/my-orders', [ApiV1Controller::class, 'myOrders'])->middleware('throttle:60,1')
        ->withoutMiddleware(VerifyCsrfToken::class)->name('v7.api.my-orders');
    Route::post('/leads', [ApiV1Controller::class, 'storeLead'])->middleware('throttle:30,1')
        ->withoutMiddleware(VerifyCsrfToken::class)->name('v7.api.leads.store');
});
