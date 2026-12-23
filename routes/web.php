<?php

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Account\AddressController;
use App\Http\Controllers\Account\OrderController as AccountOrderController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\MySizeAssistController;
use App\Http\Controllers\OrderTrackingController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductReviewController;
use App\Http\Controllers\RestockNotificationController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\StyleHintController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', StorefrontController::class)->name('home');

Route::get('/katalog', CatalogController::class)->name('catalog.index');

Route::get('/stylehint', [StyleHintController::class, 'index'])->name('stylehint.index');
Route::get('/stylehint/{slug}', [StyleHintController::class, 'show'])->name('stylehint.show');
Route::post('/stylehint/{slug}/keranjang', [StyleHintController::class, 'addToCart'])->name('stylehint.cart');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.attempt');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.store');
});

Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/produk/{slug}', ProductController::class)->name('products.show');
Route::post('/produk/{slug}/mysize', [MySizeAssistController::class, 'store'])->name('mysize.store');
Route::post('/produk/{slug}/ulasan', [ProductReviewController::class, 'store'])->middleware('throttle:10,1')->name('reviews.store');
Route::post('/produk/{slug}/restock-alerts', [RestockNotificationController::class, 'store'])->middleware('throttle:10,1')->name('restock.store');
Route::delete('/mysize', [MySizeAssistController::class, 'destroy'])->name('mysize.destroy');

Route::get('/favorit', [WishlistController::class, 'index'])->name('wishlist.show');
Route::post('/favorit/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');

Route::get('/keranjang', [CartController::class, 'index'])->name('cart.show');
Route::post('/keranjang/tambah', [CartController::class, 'add'])->name('cart.add');
Route::patch('/keranjang/update', [CartController::class, 'update'])->name('cart.update');
Route::delete('/keranjang/hapus', [CartController::class, 'remove'])->name('cart.remove');

Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/pesanan/{order:order_number}', [CheckoutController::class, 'success'])->name('checkout.success');
Route::post('/pesanan/{order:order_number}/bayar', [PaymentCallbackController::class, 'simulatePay'])->name('payment.simulate');
Route::post('/pembayaran/webhook', [PaymentCallbackController::class, 'webhook'])->name('payment.webhook');

Route::get('/lacak-pesanan', [OrderTrackingController::class, 'create'])->name('tracking.form');
Route::post('/lacak-pesanan', [OrderTrackingController::class, 'lookup'])->middleware('throttle:10,1')->name('tracking.lookup');

Route::middleware('auth')->prefix('akun')->name('account.')->group(function () {
    Route::get('/', AccountController::class)->name('index');
    Route::get('/pesanan', [AccountOrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order:order_number}', [AccountOrderController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{order:order_number}/beli-lagi', [AccountOrderController::class, 'reorder'])->name('orders.reorder');
    Route::get('/alamat', [AddressController::class, 'index'])->name('addresses.index');
    Route::post('/alamat', [AddressController::class, 'store'])->name('addresses.store');
    Route::get('/alamat/{address}/ubah', [AddressController::class, 'edit'])->name('addresses.edit');
    Route::put('/alamat/{address}', [AddressController::class, 'update'])->name('addresses.update');
    Route::patch('/alamat/{address}/utama', [AddressController::class, 'makeDefault'])->name('addresses.default');
    Route::delete('/alamat/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');
});

Route::middleware(['auth', 'can:access-admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::get('/produk', [AdminProductController::class, 'index'])->name('products.index');
    Route::get('/produk/{product}', [AdminProductController::class, 'edit'])->name('products.edit');
    Route::put('/produk/{product}', [AdminProductController::class, 'update'])->name('products.update');
    Route::get('/pesanan', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::patch('/pesanan/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
});
