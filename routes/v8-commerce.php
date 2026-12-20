<?php

use App\Http\Controllers\V8\V8CommerceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Arman v8 (section A) routes
|--------------------------------------------------------------------------
| Required from routes/web.php BEFORE routes/v5-commerce.php (which holds
| the 404 fallback). Feature gates live in config arman.v8.* plus the
| existing module toggles; controllers enforce ownership/policies.
*/

// Shipment tracking for an order (owner / session / invoice token).
Route::get('/orders/{number}/tracking', [V8CommerceController::class, 'orderTracking'])
    ->middleware('throttle:30,1')->name('v8.orders.tracking');

Route::middleware('auth')->group(function (): void {
    // Printable shipment label (staff or order owner).
    Route::get('/shipments/{shipment}/label', [V8CommerceController::class, 'shipmentLabel'])
        ->whereNumber('shipment')->name('v8.shipments.label');

    // Subscription gateway token (own subscription only; never a card).
    Route::middleware('module:subscriptions')->group(function (): void {
        Route::post('/account/subscriptions/{id}/payment-token', [V8CommerceController::class, 'attachSubscriptionToken'])
            ->whereNumber('id')->middleware('throttle:10,1')->name('v8.subscriptions.token.store');
        Route::delete('/account/subscriptions/{id}/payment-token', [V8CommerceController::class, 'detachSubscriptionToken'])
            ->whereNumber('id')->name('v8.subscriptions.token.destroy');
    });

    // Vendor partial settlement + settlement CSV.
    Route::middleware('module:marketplace')->group(function (): void {
        Route::post('/vendor-commissions/{commission}/partial-settle', [V8CommerceController::class, 'partialSettle'])
            ->whereNumber('commission')->middleware('throttle:20,1')->name('v8.vendor.partial-settle');
        Route::get('/vendor-settlements.csv', [V8CommerceController::class, 'settlementCsv'])
            ->middleware('throttle:10,1')->name('v8.vendor.settlements.csv');
    });

    // Accounting trial-balance CSV (staff policy in controller).
    Route::get('/accounting/trial-balance.csv', [V8CommerceController::class, 'trialBalanceCsv'])
        ->middleware('throttle:10,1')->name('v8.accounting.trial-balance.csv');

    // Notification preferences + Web Push subscription.
    Route::get('/account/notification-preferences', [V8CommerceController::class, 'notificationPreferences'])
        ->name('v8.notifications.preferences');
    Route::post('/account/notification-preferences', [V8CommerceController::class, 'notificationPreferences'])
        ->middleware('throttle:20,1')->name('v8.notifications.preferences.store');
    Route::get('/push/vapid-public-key', [V8CommerceController::class, 'vapidPublicKey'])
        ->middleware('throttle:30,1')->name('v8.push.vapid-key');
    Route::post('/account/push-subscriptions', [V8CommerceController::class, 'pushSubscribe'])
        ->middleware('throttle:20,1')->name('v8.push.subscribe');
    Route::delete('/account/push-subscriptions', [V8CommerceController::class, 'pushUnsubscribe'])
        ->name('v8.push.unsubscribe');

    // Privacy: own-data export + password-confirmed deletion.
    Route::get('/account/privacy/export', [V8CommerceController::class, 'privacyExport'])
        ->middleware('throttle:5,1')->name('v8.privacy.export');
    Route::post('/account/privacy/delete', [V8CommerceController::class, 'privacyDelete'])
        ->middleware('throttle:3,1')->name('v8.privacy.delete');
});

// Experiment conversion ping (aggregate only, rate-limited).
Route::post('/experiments/{key}/convert', [V8CommerceController::class, 'experimentConvert'])
    ->where('key', '[A-Za-z0-9_-]+')->middleware('throttle:60,1')
    ->name('v8.experiments.convert');
