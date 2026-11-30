<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderTrackingController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MenuController::class, 'index'])->name('menu');
Route::get('/menu/{menu}', [MenuController::class, 'show'])->name('menu.show');

// Keranjang
Route::get('/cart', [CartController::class, 'show'])->name('cart.show');
Route::post('/cart', [CartController::class, 'add'])->name('cart.add')->block();
Route::patch('/cart/{index}', [CartController::class, 'update'])->name('cart.update')->whereNumber('index')->block();
Route::delete('/cart/{index}', [CartController::class, 'remove'])->name('cart.remove')->whereNumber('index')->block();
Route::post('/cart/promo', [CartController::class , 'promo'])->name('cart.promo')->block();

// Checkout
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store')->block();

// Order
Route::get('/order/{order}', [OrderTrackingController::class, 'show'])->name('order.show');
Route::post('/order/{order}/review', [ReviewController::class, 'store'])->name('review.store');

Route::prefix('admin')->name('admin.')->middleware('cache.headers:private;no_store')->group(function () {
    Route::middleware('guest:web')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'show'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'store'])->middleware('throttle:seller-login')->name('authenticate');
    });

    Route::post('/logout', [AdminAuthController::class, 'destroy'])->middleware('auth:web')->name('logout');

    Route::middleware(['auth:web', 'can:access-seller'])->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');

        Route::get('/orders/{order:id}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order:id}/status', [AdminOrderController::class, 'advance'])->name('orders.advance');
        Route::patch('/orders/{order:id}/payment', [AdminOrderController::class, 'confirmCash'])->name('orders.confirm-cash');
    });
});
