<?php
use App\Http\Controllers\Front\AccountController;
use App\Http\Controllers\Front\ArticleController;
use App\Http\Controllers\Front\CartController;
use App\Http\Controllers\Front\BookingController;
use App\Http\Controllers\Front\CheckoutController;
use App\Http\Controllers\Front\ContentController;
use App\Http\Controllers\Front\CommentController;
use App\Http\Controllers\Front\ContactController;
use App\Http\Controllers\Front\CustomFormController;
use App\Http\Controllers\Front\HomeController;
use App\Http\Controllers\Front\NewsletterController;
use App\Http\Controllers\Front\PageController;
use App\Http\Controllers\Front\ProductController;
use App\Http\Controllers\Front\QuoteController;
use App\Http\Controllers\Front\ShowcaseController;
use App\Http\Controllers\Front\SearchController;
use App\Http\Controllers\Front\SitemapController;
use App\Http\Controllers\AdminExportController;
use App\Http\Controllers\Front\DownloadController;
use App\Http\Controllers\Front\InvoiceController;
use App\Http\Controllers\Front\LocaleController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\TwoFactorController;
use Illuminate\Support\Facades\Route;

// Web installer (locks itself after installation).
Route::get('/install', [InstallController::class, 'show'])->name('install');
Route::post('/install', [InstallController::class, 'store'])->middleware('throttle:5,1')->name('install.store');

Route::get('/', HomeController::class)->name('home');
Route::middleware('module:blog')->group(function (): void {
    Route::get('/articles', [ArticleController::class,'index'])->name('articles.index');
    Route::get('/articles/{slug}', [ArticleController::class,'show'])->name('articles.show');
});
Route::get('/products', [ProductController::class,'index'])->name('products.index');
Route::get('/products/{slug}', [ProductController::class,'show'])->name('products.show');
Route::get('/page/{slug}', [PageController::class,'show'])->name('pages.show');
Route::get('/search', SearchController::class)->name('search');
Route::get('/contact', [ContactController::class,'create'])->name('contact.create');
Route::post('/contact', [ContactController::class,'store'])->middleware('throttle:5,1')->name('contact.store');
Route::get('/locale/{locale}', [LocaleController::class,'switch'])->name('locale.switch');
Route::get('/sitemap.xml', [SitemapController::class,'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class,'robots'])->name('robots');

// Commerce capabilities are independent of the site profile: any site
// (industrial, medical, education, ...) can enable cart, quote and booking
// in any combination from Commerce settings without changing profile.
Route::middleware('commerce:quote')->group(function (): void {
    Route::get('/products/{slug}/quote', [QuoteController::class,'create'])->name('products.quote.create');
    Route::post('/products/{slug}/quote', [QuoteController::class,'store'])
        ->middleware('throttle:5,1')->name('products.quote');
});

// Showcase sections: portfolio, team, FAQ, certificates, services.
Route::get('/{section}', [ShowcaseController::class,'index'])
    ->where('section', 'portfolio|team|faq|certificates|services-list')->name('showcase.index');
Route::get('/{section}/{slug}', [ShowcaseController::class,'show'])
    ->where('section', 'portfolio|team|faq|certificates|services-list')->name('showcase.show');

// Booking is also a capability: legacy installs derive it from the module.
Route::middleware('commerce:booking')->group(function (): void {
    Route::get('/booking', [BookingController::class,'create'])->name('booking.create');
    Route::post('/booking', [BookingController::class,'store'])->middleware('throttle:5,1')->name('booking.store');
});

// Custom content types defined from the panel.
Route::middleware('module:custom_content')->group(function (): void {
    Route::get('/content/{type}', [ContentController::class,'index'])->name('content.index');
    Route::get('/content/{type}/{slug}', [ContentController::class,'show'])->name('content.show');
});

// Cart + checkout, only when the cart capability is enabled for this site.
Route::middleware('commerce:cart')->group(function (): void {
    Route::get('/cart', [CartController::class,'index'])->name('cart.index');
    Route::get('/cart/mini', [CartController::class,'miniCart'])->name('cart.mini');
    Route::post('/cart/add/{slug}', [CartController::class,'add'])->name('cart.add');
    Route::post('/cart/update', [CartController::class,'update'])->name('cart.update');
    Route::post('/cart/remove/{key}', [CartController::class,'remove'])
        ->where('key', '[0-9]+(:[0-9]+)?')->name('cart.remove');
    Route::post('/cart/clear', [CartController::class,'clear'])->name('cart.clear');
    Route::post('/cart/coupon', [CartController::class,'applyCoupon'])->name('cart.coupon');
    Route::post('/cart/coupon/remove', [CartController::class,'removeCoupon'])->name('cart.coupon.remove');
    Route::post('/cart/capture', [CartController::class,'captureContact'])
        ->middleware('throttle:10,1')->name('cart.capture');
    Route::get('/checkout', [CheckoutController::class,'create'])->name('checkout.create');
    Route::post('/checkout', [CheckoutController::class,'store'])->middleware('throttle:10,1')->name('checkout.store');
    Route::get('/checkout/done/{number}', [CheckoutController::class,'done'])->name('checkout.done');
});

// Existing orders stay reachable even if cart is later disabled; ownership
// and invoice-token checks live inside the controllers.
Route::post('/orders/{number}/pay', [CheckoutController::class,'pay'])
    ->middleware('throttle:10,1')->name('orders.pay');
Route::post('/checkout/{number}/pay', [CheckoutController::class,'pay'])
    ->middleware('throttle:10,1')->name('checkout.pay');
Route::post('/orders/{number}/receipt', [CheckoutController::class,'uploadReceipt'])
    ->middleware('throttle:10,1')->name('orders.receipt');
Route::post('/installments/{installment}/pay', [CheckoutController::class,'payInstallment'])
    ->middleware(['auth','throttle:10,1'])->name('installments.pay');
Route::get('/invoice/{number}', [InvoiceController::class,'show'])->name('invoice.show');
Route::get('/invoice/{number}/{token}', [InvoiceController::class,'show'])->name('invoice.token');
Route::get('/download/{number}/{item}', [DownloadController::class,'download'])
    ->whereNumber('item')->name('download.item');
Route::get('/payment/callback', [CheckoutController::class,'callback'])->name('payment.callback');

// Customer account is independent of the cart switch (orders, downloads,
// installments and invoices must remain reachable).
Route::middleware('guest')->group(function (): void {
    Route::get('/account/login', [AccountController::class,'showLogin'])->name('account.login');
    Route::post('/account/login', [AccountController::class,'login'])->middleware('throttle:10,1');
    Route::get('/account/register', [AccountController::class,'showRegister'])->name('account.register');
    Route::post('/account/register', [AccountController::class,'register'])->middleware('throttle:5,1');
});
Route::middleware('auth')->group(function (): void {
    Route::post('/account/logout', [AccountController::class,'logout'])->name('account.logout');
    Route::get('/account/orders', [AccountController::class,'orders'])->name('account.orders');
    Route::get('/account/orders/{number}', [AccountController::class,'order'])->name('account.order');
    Route::get('/account/orders/{number}/invoice', [AccountController::class,'invoice'])->name('account.invoice');
    Route::post('/account/orders/{number}/reorder', [AccountController::class,'reorder'])->name('orders.reorder');
    Route::get('/account/downloads', [AccountController::class,'downloads'])->name('account.downloads');
    Route::get('/account/installments', [AccountController::class,'installments'])->name('account.installments');
    Route::post('/admin/design-zoom-lock', [\App\Http\Controllers\Admin\DesignZoomLockController::class,'update'])->middleware('auth')->name('admin.design-zoom-lock');
    Route::get('/admin/exports/leads', [AdminExportController::class,'leads'])
        ->middleware(\App\Http\Middleware\EnsureSiteAccess::class.':admin,editor,shop_manager')
        ->name('admin.exports.leads');
    Route::get('/two-factor', [TwoFactorController::class,'show'])->name('two-factor.challenge');
    Route::post('/two-factor', [TwoFactorController::class,'verify'])
        ->middleware('throttle:10,1')->name('two-factor.verify');
});

// Form builder module.
Route::middleware('module:forms')->group(function (): void {
    Route::get('/forms/{slug}', [CustomFormController::class,'show'])->name('forms.show');
    Route::post('/forms/{slug}', [CustomFormController::class,'store'])->middleware('throttle:10,1')->name('forms.store');
});

// Newsletter module.
Route::middleware('module:newsletter')->group(function (): void {
    Route::post('/newsletter/subscribe', [NewsletterController::class,'subscribe'])
        ->middleware('throttle:5,1')->name('newsletter.subscribe');
    Route::get('/newsletter/confirm/{token}', [NewsletterController::class,'confirm'])->name('newsletter.confirm');
    Route::get('/newsletter/unsubscribe/{token}', [NewsletterController::class,'unsubscribe'])->name('newsletter.unsubscribe');
});

// Comments module.
Route::post('/comments/{type}/{slug}', [CommentController::class,'store'])
    ->middleware(['module:comments','throttle:5,1'])->name('comments.store');


// V5: visual builder, module packages, locale-prefixed mirrors.
require __DIR__.'/v5-builder.php';
// V5: CRM, analytics, courses, restaurant, calendar booking, consultation.
require __DIR__.'/v5-growth.php';
// V6: PWA routes (manifest/service worker/offline), before the fallback.
require __DIR__.'/v6-core.php';
// V6: search suggest, campaign tracking, restaurant payment, WP importer.
require __DIR__.'/v6-commerce.php';
// V7: marketplace/subscriptions/licenses + industry modules + API v1.
require __DIR__.'/v7-backend.php';
// V8 (section A): shipping/subscriptions/settlement/accounting/notifications/privacy.
require __DIR__.'/v8-commerce.php';
// V8 front: industry detail pages, saved search, recommendations, /en mirrors.
require __DIR__.'/v8-front.php';
// V5: performance/commerce extras; contains the 404 fallback, keep last.
require __DIR__.'/v5-commerce.php';
