<?php

use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ShopController::class, 'index']);
Route::get('/products/{slug}', [ShopController::class, 'product']);
Route::post('/products/{slug}/order', [ShopController::class, 'order'])->middleware('throttle:12,1');
Route::view('/login', 'login')->name('login');
Route::post('/login', [ShopController::class, 'login'])->middleware('throttle:5,1');
Route::middleware('auth')->group(function () {
    Route::get('/admin', fn () => response()->file(public_path('dashboard/index.html')));
    Route::get('/admin/data', [ShopController::class, 'dashboard']);
    Route::post('/admin/products', [ShopController::class, 'createProduct']);
    Route::post('/logout', [ShopController::class, 'logout']);
});
