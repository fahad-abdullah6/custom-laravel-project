<?php

use App\Http\Controllers\PageController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ShopController::class, 'index']);
Route::pattern('pageSlug', '[a-z0-9-]{1,100}');
Route::get('/p/{pageSlug}', [PageController::class, 'show']);
Route::get('/products/{slug}', [ShopController::class, 'product']);
Route::post('/products/{slug}/order', [ShopController::class, 'order'])->middleware('throttle:12,1');
Route::view('/login', 'login')->name('login');
Route::post('/login', [ShopController::class, 'login'])->middleware('throttle:5,1');
Route::middleware('auth')->group(function () {
    Route::get('/admin/pages/{pageSlug}', [PageController::class, 'load']);
    Route::put('/admin/pages/{pageSlug}', [PageController::class, 'save']);
    Route::get('/admin/preview/{pageSlug}', [PageController::class, 'preview']);
    Route::get('/admin', fn () => response()->file(public_path('dashboard/index.html')));
    Route::get('/admin/data', [ShopController::class, 'dashboard']);
    Route::post('/admin/products', [ShopController::class, 'createProduct']);
    Route::post('/logout', [ShopController::class, 'logout']);
});
