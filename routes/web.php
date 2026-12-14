<?php

use App\Http\Controllers\FulfilmentController;
use App\Http\Controllers\AdminCommerceController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

Route::get('/media/{filename}', [\App\Http\Controllers\MediaController::class, 'show'])->where('filename', '[a-zA-Z0-9.-]+');
Route::get('/', [ShopController::class, 'index']);
Route::get('/shop', [ShopController::class, 'shop'])->name('shop');
Route::get('/category/{category}', [ShopController::class, 'category'])->name('category');
Route::get('/cart', [ShopController::class, 'cart'])->name('cart');
Route::get('/checkout', [ShopController::class, 'checkout'])->name('checkout');
Route::post('/checkout/draft', [ShopController::class, 'saveCheckoutDraft'])->middleware('throttle:30,1');
Route::post('/checkout', [ShopController::class, 'placeCartOrder'])->middleware('throttle:12,1');
Route::get('/thank-you/{reference}', [ShopController::class, 'thankYou'])->name('thank-you');

Route::post('/payments/start/{reference}', [FulfilmentController::class, 'payment'])->middleware('throttle:6,1');
Route::post('/payments/confirm', [FulfilmentController::class, 'confirm'])->middleware('throttle:120,1');
Route::post('/payments/incomplete', fn () => response('পেমেন্ট সম্পন্ন হয়নি।'));
Route::pattern('pageSlug', '[a-z0-9-]{1,100}');
Route::get('/p/{pageSlug}', [PageController::class, 'show']);
Route::get('/products/{slug}', [ShopController::class, 'product']);
Route::post('/products/{slug}/order', [ShopController::class, 'order'])->middleware('throttle:12,1');
Route::view('/login', 'login')->name('login');
Route::post('/login', [ShopController::class, 'login'])->middleware('throttle:5,1');
Route::middleware(['auth', \App\Http\Middleware\AdminAccess::class])->group(function () {
    Route::get('/admin/staff', [\App\Http\Controllers\StaffController::class, 'index']);
    Route::post('/admin/staff', [\App\Http\Controllers\StaffController::class, 'save']);
    Route::patch('/admin/staff/{id}', [\App\Http\Controllers\StaffController::class, 'save'])->whereNumber('id');
    Route::get('/admin/tracking/events', [AdminCommerceController::class, 'trackingEvents']);
    Route::get('/admin/customers', [AdminCommerceController::class, 'customers']);
    Route::get('/admin/media', [\App\Http\Controllers\MediaController::class, 'index']);
    Route::post('/admin/media', [\App\Http\Controllers\MediaController::class, 'upload']);
    Route::get('/admin/checkouts/abandoned', [AdminCommerceController::class, 'abandonedCheckouts']);
    Route::get('/admin/orders/incomplete', [AdminCommerceController::class, 'incompleteOrders']);
    Route::get('/admin/pages', [PageController::class, 'index']);
    Route::delete('/admin/pages/{pageSlug}', [PageController::class, 'destroy']);
    Route::post('/admin/products/{id}/duplicate', [AdminCommerceController::class, 'duplicateProduct'])->whereNumber('id');
    Route::patch('/admin/products/{id}', [AdminCommerceController::class, 'updateProduct'])->whereNumber('id');
    Route::get('/admin/products/export', [\App\Http\Controllers\ProductTransferController::class, 'export']);
    Route::post('/admin/products/import', [\App\Http\Controllers\ProductTransferController::class, 'import']);
    Route::get('/admin/products', [AdminCommerceController::class, 'products']);
    Route::get('/admin/products/{id}', [AdminCommerceController::class, 'product'])->whereNumber('id');
    Route::delete('/admin/products/{id}', [AdminCommerceController::class, 'deleteProduct'])->whereNumber('id');
    Route::patch('/admin/orders/{id}', [AdminCommerceController::class, 'updateOrder'])->whereNumber('id');
    Route::get('/admin/orders/{id}/invoice', [AdminCommerceController::class, 'invoice'])->whereNumber('id');
    Route::post('/admin/orders/{id}/book', [FulfilmentController::class, 'book'])->whereNumber('id');
    Route::get('/admin/pages/{pageSlug}', [PageController::class, 'load']);
    Route::put('/admin/pages/{pageSlug}', [PageController::class, 'save']);
    Route::post('/admin/preview/{pageSlug}', [PageController::class, 'canvas']);
    Route::get('/admin/preview/{pageSlug}', [PageController::class, 'preview']);
    Route::get('/admin', fn () => response()->file(public_path('dashboard/index.html')));
    Route::get('/admin/data', [ShopController::class, 'dashboard']);
    Route::post('/admin/products', [ShopController::class, 'createProduct']);
    Route::post('/logout', [ShopController::class, 'logout']);
});
