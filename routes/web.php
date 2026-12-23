<?php

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Account\AddressController;
use App\Http\Controllers\Account\OrderController as AccountOrderController;
use App\Http\Controllers\Account\ReturnRequestController as AccountReturnRequestController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FlashSaleController as AdminFlashSaleController;
use App\Http\Controllers\Admin\LandingPageController as AdminLandingPageController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\RestockController as AdminRestockController;
use App\Http\Controllers\Admin\ReturnRequestController as AdminReturnRequestController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\StyleHintController as AdminStyleHintController;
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
use App\Http\Controllers\StylistController;
use App\Http\Controllers\TryLookController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', StorefrontController::class)->name('home');

Route::get('/katalog', CatalogController::class)->name('catalog.index');

Route::get('/stylehint', [StyleHintController::class, 'index'])->name('stylehint.index');
Route::get('/try-the-look', TryLookController::class)->name('try-look');
Route::get('/stylehint/{slug}', [StyleHintController::class, 'show'])->name('stylehint.show');
Route::post('/stylehint/{slug}/keranjang', [StyleHintController::class, 'addToCart'])->name('stylehint.cart');

Route::get('/stylist', [StylistController::class, 'index'])->name('stylist.index');
Route::post('/stylist/ask', [StylistController::class, 'ask'])->middleware('throttle:30,1')->name('stylist.ask');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.attempt');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.store');
    Route::get('/lupa-kata-sandi', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/lupa-kata-sandi', [AuthController::class, 'sendResetLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/atur-ulang-kata-sandi/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/atur-ulang-kata-sandi', [AuthController::class, 'resetPassword'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/email/verifikasi', [AuthController::class, 'showVerifyEmail'])->name('verification.notice');
    Route::get('/email/verifikasi/{id}/{hash}', [AuthController::class, 'verifyEmail'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verifikasi/kirim-ulang', [AuthController::class, 'resendVerification'])->middleware('throttle:6,1')->name('verification.send');
});

Route::get('/produk/{slug}', ProductController::class)->name('products.show');
Route::post('/produk/{slug}/mysize', [MySizeAssistController::class, 'store'])->name('mysize.store');
Route::post('/produk/{slug}/ulasan', [ProductReviewController::class, 'store'])->middleware('throttle:10,1')->name('reviews.store');
Route::post('/produk/{slug}/restock-alerts', [RestockNotificationController::class, 'store'])->middleware('throttle:10,1')->name('restock.store');
Route::delete('/mysize', [MySizeAssistController::class, 'destroy'])->name('mysize.destroy');

Route::get('/favorit', [WishlistController::class, 'index'])->name('wishlist.show');
Route::post('/favorit/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');

Route::get('/keranjang', [CartController::class, 'index'])->name('cart.show');
Route::get('/keranjang/ringkasan', [CartController::class, 'summary'])->name('cart.summary');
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
    Route::get('/', [AccountController::class, 'index'])->name('index');
    Route::patch('/profil', [AccountController::class, 'updateProfile'])->name('profile.update');
    Route::put('/kata-sandi', [AccountController::class, 'updatePassword'])->name('password.update');
    Route::get('/pesanan', [AccountOrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order:order_number}', [AccountOrderController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{order:order_number}/batal', [AccountOrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/pesanan/{order:order_number}/terima', [AccountOrderController::class, 'complete'])->name('orders.complete');
    Route::post('/pesanan/{order:order_number}/beli-lagi', [AccountOrderController::class, 'reorder'])->name('orders.reorder');
    Route::post('/pesanan/{order:order_number}/pengajuan', [AccountReturnRequestController::class, 'store'])->name('orders.returns.store');
    Route::get('/alamat', [AddressController::class, 'index'])->name('addresses.index');
    Route::post('/alamat', [AddressController::class, 'store'])->name('addresses.store');
    Route::get('/alamat/{address}/ubah', [AddressController::class, 'edit'])->name('addresses.edit');
    Route::put('/alamat/{address}', [AddressController::class, 'update'])->name('addresses.update');
    Route::patch('/alamat/{address}/utama', [AddressController::class, 'makeDefault'])->name('addresses.default');
    Route::delete('/alamat/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');
});

Route::get('/admin/masuk', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/masuk', [AdminAuthController::class, 'login'])->middleware('throttle:6,1')->name('admin.login.attempt');

Route::middleware(['auth', 'can:access-admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::get('/produk', [AdminProductController::class, 'index'])->name('products.index');
    Route::get('/produk/tambah', [AdminProductController::class, 'create'])->name('products.create');
    Route::post('/produk', [AdminProductController::class, 'store'])->name('products.store');
    Route::get('/produk/{product}', [AdminProductController::class, 'edit'])->name('products.edit');
    Route::put('/produk/{product}', [AdminProductController::class, 'update'])->name('products.update');
    Route::delete('/produk/{product}', [AdminProductController::class, 'destroy'])->name('products.destroy');
    Route::post('/produk/{product}/varian', [AdminProductController::class, 'storeVariant'])->name('products.variants.store');
    Route::delete('/produk/{product}/varian/{variant}', [AdminProductController::class, 'destroyVariant'])->name('products.variants.destroy');
    Route::get('/pesanan', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::patch('/pesanan/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
    Route::patch('/pesanan/{order}/pengajuan/{returnRequest}', [AdminReturnRequestController::class, 'update'])->name('orders.returns.update');
    Route::patch('/pesanan/{order}/pengajuan/{returnRequest}/refund', [AdminReturnRequestController::class, 'completeRefund'])->name('orders.returns.refund');
    Route::get('/retur', [AdminReturnRequestController::class, 'index'])->name('returns.index');
    Route::get('/restock', [AdminRestockController::class, 'index'])->name('restock.index');
    Route::post('/restock/kirim', [AdminRestockController::class, 'dispatch'])->name('restock.dispatch');
    Route::get('/ulasan', [AdminReviewController::class, 'index'])->name('reviews.index');
    Route::delete('/ulasan/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');
    Route::get('/stylehint', [AdminStyleHintController::class, 'index'])->name('stylehint.index');
    Route::get('/stylehint/tambah', [AdminStyleHintController::class, 'create'])->name('stylehint.create');
    Route::post('/stylehint', [AdminStyleHintController::class, 'store'])->name('stylehint.store');
    Route::get('/stylehint/{styleHint}', [AdminStyleHintController::class, 'edit'])->name('stylehint.edit');
    Route::put('/stylehint/{styleHint}', [AdminStyleHintController::class, 'update'])->name('stylehint.update');
    Route::delete('/stylehint/{styleHint}', [AdminStyleHintController::class, 'destroy'])->name('stylehint.destroy');
    Route::get('/flash-sale', [AdminFlashSaleController::class, 'index'])->name('flash-sale.index');
    Route::post('/flash-sale', [AdminFlashSaleController::class, 'store'])->name('flash-sale.store');
    Route::delete('/flash-sale/{product}', [AdminFlashSaleController::class, 'destroy'])->name('flash-sale.destroy');
    Route::get('/landing-page', [AdminLandingPageController::class, 'edit'])->name('landing-page.edit');
    Route::put('/landing-page', [AdminLandingPageController::class, 'update'])->name('landing-page.update');
    Route::post('/landing-page/reset', [AdminLandingPageController::class, 'reset'])->name('landing-page.reset');
});
