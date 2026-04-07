<?php

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Admin\AdminController;
use App\Http\Controllers\Api\V1\Merchant\ProductController as MerchantProductController;
use App\Http\Controllers\Api\V1\Merchant\OrderController as MerchantOrderController;
use App\Http\Controllers\Api\V1\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Api\V1\Customer\ProductController as CustomerProductController;
use App\Http\Middleware\SetTenantSchema;
use Illuminate\Support\Facades\Route;

// ── 1. AUTH ───────────────────────────────────────────────────────────────────
Route::prefix('auth')->name('v1.auth.')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login',    [AuthController::class, 'login'])->name('login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/me',      [AuthController::class, 'me'])->name('me');
    });
});

// ── 2. ADMIN — 120 req/min ────────────────────────────────────────────────────
Route::prefix('admin')
    ->name('v1.admin.')
    ->middleware(['auth:sanctum', 'role:admin', 'throttle:admin'])
    ->group(function () {
        Route::get('/merchants',                      [AdminController::class, 'merchants'])->name('merchants.index');
        Route::patch('/merchants/{merchant}/approve', [AdminController::class, 'approveMerchant'])->name('merchants.approve');
        Route::patch('/merchants/{merchant}/reject',  [AdminController::class, 'rejectMerchant'])->name('merchants.reject');
        Route::get('/orders',                        [AdminController::class, 'orders'])->name('orders.index');
        Route::get('/orders/{orderId}',              [AdminController::class, 'orderDetail'])->name('orders.show');
    });

// ── 3. MERCHANT — 60 req/min (import: 5 req/min) ─────────────────────────────
Route::prefix('merchant')
    ->name('v1.merchant.')
    ->middleware(['auth:sanctum', 'role:merchant', SetTenantSchema::class, 'throttle:merchant'])
    ->group(function () {
        // Import has its own stricter throttle — must be declared BEFORE apiResource
        Route::post('/products/import', [MerchantProductController::class, 'import'])
            ->middleware('throttle:merchant-import')
            ->name('products.import');

        Route::patch('/products/{product}/stock', [MerchantProductController::class, 'updateStock'])->name('products.stock');
        Route::apiResource('products', MerchantProductController::class);

        Route::get('/orders',                  [MerchantOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}',          [MerchantOrderController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order}/status', [MerchantOrderController::class, 'updateStatus'])->name('orders.status');
    });

// ── 4. CUSTOMER — 30 req/min (orders: 10 req/min) ────────────────────────────
Route::prefix('customer')
    ->name('v1.customer.')
    ->middleware(['auth:sanctum', 'role:customer', 'throttle:customer'])
    ->group(function () {
        // Order placement has its own stricter throttle
        Route::post('/orders', [CustomerOrderController::class, 'store'])
            ->middleware('throttle:customer-orders')
            ->name('orders.store');

        Route::get('/orders',         [CustomerOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [CustomerOrderController::class, 'show'])->name('orders.show');
    });

// ── 5. PUBLIC — 20 req/min, no auth ──────────────────────────────────────────
Route::prefix('products')
    ->name('v1.products.')
    ->middleware('throttle:public')
    ->group(function () {
        Route::get('/',          [CustomerProductController::class, 'index'])->name('index');
        Route::get('/{product}', [CustomerProductController::class, 'show'])->name('show');
    });