<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\MenuController as AdminMenuController;
use App\Http\Controllers\Admin\OptionController as AdminOptionController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\LoyaltyController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderTrackingController;
use App\Http\Controllers\QueueBoardController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MenuController::class, 'index'])->name('menu');

// Keranjang
Route::post('/cart', [CartController::class, 'add'])->name('cart.add');
Route::patch('/cart/{index}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{index}', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/promo', [CartController::class , 'promo'])->name('cart.promo');

// Checkout
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

// Order

// Order
Route::get('/order/{order}', [OrderTrackingController::class, 'show'])->name('order.show');

Route::post('/order/{order}/payment/confirm', [OrderTrackingController::class, 'confirmPayment'])
    ->name('order.payment.confirm');

Route::post('/order/{order}/review', [ReviewController::class, 'store'])->name('review.store');

Route::get('/order/{order}/status', [OrderTrackingController::class, 'status'])
    ->middleware('throttle:60,1')
    ->name('order.status');

// Layar antrian
Route::get('/antrian', [QueueBoardController::class, 'show'])->name('queue.board');
Route::get('/antrian/data', [QueueBoardController::class, 'data'])->middleware('throttle:60,1')->name('queue.board.data');

// Loyalty
Route::get('/loyalty', [LoyaltyController::class, 'show'])->name('loyalty.show')->middleware('throttle:30,1');

// Menu dan Cart
Route::get('/menu/{menu}', [MenuController::class, 'show'])->name('menu.show');
Route::get('/cart', [CartController::class, 'show'])->name('cart.show');

// Admin
Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/admin/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function (){
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    
    Route::get('/antrian', [QueueBoardController::class, 'admin'])->name('queue');

    Route::get('/order', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::patch('/order/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');

    Route::resource('menus', AdminMenuController::class)->except('show');
    Route::patch('/menus/{menu}/stock', [AdminMenuController::class, 'updateStock'])->name('menus.stock');

    Route::post('/menus/{menu}/groups', [AdminOptionController::class, 'storeGroup'])->name('groups.store');
    Route::patch('/groups/{group}', [AdminOptionController::class, 'updateGroup'])->name('groups.update');
    Route::delete('/groups/{group}', [AdminOptionController::class, 'destroyGroup'])->name('groups.destroy');
    Route::post('/groups/{group}/choices', [AdminOptionController::class, 'storeChoice'])->name('choices.store');
    Route::patch('/choices/{choice}', [AdminOptionController::class, 'updateChoice'])->name('choices.update');
    Route::delete('/choices/{choice}', [AdminOptionController::class, 'destroyChoice'])->name('choices.destroy');
});

Route::post('/admin/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');