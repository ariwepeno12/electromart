<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'index'])->name('home');
Route::get('/produk/{product}', [StorefrontController::class, 'show'])->name('products.show');
Route::post('/chatbot', ChatbotController::class)->middleware('throttle:20,1')->name('chatbot');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
});
Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:buyer,seller,admin'])->group(function () {
    Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
    Route::post('/keranjang/{product}', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/keranjang/{cartItem}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/keranjang/{cartItem}', [CartController::class, 'destroy'])->name('cart.destroy');
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{order}/batal', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/pesanan/{order}/selesaikan', [OrderController::class, 'complete'])->name('orders.complete');
    Route::get('/pembayaran/{payment}/sandbox', [PaymentController::class, 'sandbox'])->name('payments.sandbox');
    Route::post('/pembayaran/{payment}/sandbox', [PaymentController::class, 'confirmSandbox'])->name('payments.sandbox.confirm');
});

Route::middleware(['auth', 'role:seller,admin'])->prefix('penjual')->name('seller.')->group(function () {
    Route::get('/', [SellerController::class, 'dashboard'])->name('dashboard');
    Route::get('/produk/tambah', [SellerController::class, 'create'])->name('products.create');
    Route::post('/produk', [SellerController::class, 'store'])->name('products.store');
    Route::get('/produk/{product}/ubah', [SellerController::class, 'edit'])->name('products.edit');
    Route::put('/produk/{product}', [SellerController::class, 'update'])->name('products.update');
    Route::delete('/produk/{product}', [SellerController::class, 'destroy'])->name('products.destroy');
    Route::post('/pesanan/{order}/kirim', [SellerController::class, 'ship'])->name('orders.ship');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/pesanan', [AdminController::class, 'orders'])->name('orders.index');
    Route::post('/pesanan/{order}', [AdminController::class, 'updateOrder'])->name('orders.update');
    Route::get('/kategori', [AdminController::class, 'categories'])->name('categories.index');
    Route::post('/kategori', [AdminController::class, 'storeCategory'])->name('categories.store');
    Route::get('/pengguna', [AdminController::class, 'users'])->name('users.index');
});

Route::post('/payments/midtrans/webhook', [PaymentController::class, 'webhook'])->name('payments.midtrans.webhook');
