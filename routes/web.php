<?php

declare(strict_types=1);

use App\Http\Controllers\AccountAddressController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CartItemController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CheckoutResultController;
use App\Http\Controllers\FavouriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderDocumentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;
use Inertia\Middleware\EncryptHistory;

Route::get('/', HomeController::class)->name('home');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/search', [ProductController::class, 'search'])->name('products.search')->middleware('throttle:search');
Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/categories/{category:slug}', [CategoryController::class, 'show'])->name('categories.show');

// Cart routes
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/promotion', [CartController::class, 'applyPromotion'])->name('cart.promotion.apply')->middleware('throttle:promotions');
Route::middleware('throttle:cart')->group(function () {
    Route::post('/cart/sync', [CartController::class, 'sync'])->name('cart.sync');
    Route::delete('/cart/promotion', [CartController::class, 'removePromotion'])->name('cart.promotion.remove');
    Route::post('/cart/items', [CartItemController::class, 'store'])->name('cart.items.store');
    Route::patch('/cart/items/{variant}', [CartItemController::class, 'update'])->name('cart.items.update')->whereNumber('variant');
    Route::delete('/cart/items/{variant}', [CartItemController::class, 'destroy'])->name('cart.items.destroy')->whereNumber('variant');
});

// Checkout routes
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store')->middleware('throttle:10,1');
Route::get('/checkout/success', [CheckoutResultController::class, 'success'])->name('checkout.success');
Route::get('/checkout/cancel', [CheckoutResultController::class, 'cancel'])->name('checkout.cancel');
// Invoices and credit notes (account owner, or the guest session that placed the order)
Route::get('/orders/{order:public_id}/invoice', [OrderDocumentController::class, 'invoice'])->name('orders.invoice')->middleware('throttle:30,1');
Route::get('/orders/{order:public_id}/credit-notes/{refund}', [OrderDocumentController::class, 'creditNote'])->name('orders.credit-note')->scopeBindings()->middleware('throttle:30,1');
Route::post('/checkout/retry/{order:public_id}', [CheckoutResultController::class, 'retry'])->name('checkout.retry')->middleware('throttle:checkout-retry');

// Favourites routes
Route::get('/favourites', [FavouriteController::class, 'index'])->name('favourites.index');
// The wishlist used to have a second, account-only address; old links still land on it.
Route::permanentRedirect('/account/saved-rituals', '/favourites');
Route::middleware('throttle:favourites')->group(function () {
    Route::post('/favourites/sync', [FavouriteController::class, 'sync'])->name('favourites.sync');
    Route::post('/favourites/{product}', [FavouriteController::class, 'toggle'])->name('favourites.toggle');
});

// Customer Authentication routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'createLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'storeLogin'])->middleware('throttle:login');
    Route::get('/register', [AuthController::class, 'createRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'storeRegister'])->middleware('throttle:register');
});

// Signed-in pages (orders, addresses, profile) are encrypted in browser history, and logout
// clears it, so the back button on a shared computer shows nothing after sign-out.
Route::middleware(['auth', EncryptHistory::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    // Customer Account routes
    Route::get('/account/profile', [AccountController::class, 'edit'])->name('account.profile');
    Route::patch('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password.update');

    // Customer Saved Shipping Addresses
    Route::get('/account/addresses', [AccountAddressController::class, 'index'])->name('account.addresses.index');
    Route::post('/account/addresses', [AccountAddressController::class, 'store'])->name('account.addresses.store');
    Route::put('/account/addresses/{address}', [AccountAddressController::class, 'update'])->name('account.addresses.update');
    Route::delete('/account/addresses/{address}', [AccountAddressController::class, 'destroy'])->name('account.addresses.destroy');
    Route::patch('/account/addresses/{address}/default', [AccountAddressController::class, 'setDefault'])->name('account.addresses.default');

    // Customer Order History routes
    Route::get('/account/orders', [OrderController::class, 'index'])->name('account.orders.index');
    Route::get('/account/orders/{order:public_id}', [OrderController::class, 'show'])->name('account.orders.show');

    // Reviews
    Route::post('/products/{product:slug}/reviews', [ReviewController::class, 'store'])->name('products.reviews.store')->middleware('throttle:reviews');

    // Notifications (in-app; the shop sends no email)
    Route::get('/account/notifications', [NotificationController::class, 'index'])->name('account.notifications.index');
    Route::post('/account/notifications/read-all', [NotificationController::class, 'readAll'])->name('account.notifications.read-all');
    Route::post('/account/notifications/{notification}/read', [NotificationController::class, 'read'])->name('account.notifications.read')->whereUuid('notification');
});
