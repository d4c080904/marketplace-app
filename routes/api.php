<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Import semua Controller
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController; 
// Pakai 'as' biar nggak bentrok sama OrderController di atas
use App\Http\Controllers\Seller\OrderController as SellerOrderController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// --- 1. ROUTE PUBLIK ---
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->name('login');

Route::get('/products', [ProductController::class, 'index']);
Route::get('/product/{slug}', [ProductController::class, 'show']);


// --- 2. ROUTE PRIVAT (Wajib Token) ---
Route::middleware('auth:sanctum')->group(function () {
    
    // User Profile
    Route::get('/user', fn (Request $request) => $request->user());

    // Fitur Toko
    Route::post('/store', [StoreController::class, 'store']);
    Route::get('/my-store', [StoreController::class, 'myStore']);
    
    // Fitur Produk (Oleh Seller)
    Route::post('/product', [ProductController::class, 'store']);
    
    // Sistem Keranjang & Checkout
    Route::get('/cart', [CartController::class, 'getCart']);
    Route::post('/cart/add', [CartController::class, 'addToCart']);
    Route::delete('/cart/item/{id}', [CartController::class, 'removeFromCart']);
    Route::post('/checkout', [CartController::class, 'checkout']);

    // Riwayat Pesanan (Untuk Pembeli)
    Route::get('/orders', [OrderController::class, 'index']);

    // Pesanan Masuk (Untuk Penjual/Seller)
    Route::get('/seller/orders', [SellerOrderController::class, 'index']);
});