<?php

use App\Http\Controllers\Api\V1\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Api\V1\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\V1\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Api\V1\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PasswordResetController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\ResendVerificationController;
use App\Http\Controllers\Api\V1\SocialAuthController;
use App\Http\Controllers\Api\V1\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => response()->json(['status' => 'ok']));

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:auth');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('refresh', [AuthController::class, 'refresh'])->middleware('throttle:auth');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('logout-all', [AuthController::class, 'logoutAll']);
        Route::get('me', [AuthController::class, 'me']);
    });

    Route::post('forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:auth');
    Route::post('reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:auth');

    Route::get('email/verify/{id}/{hash}', VerifyEmailController::class)
        ->whereNumber('id')
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::middleware('auth:sanctum')->group(function () {
        // ... logout, logout-all, me giữ nguyên ...
        Route::post('email/resend', ResendVerificationController::class)->middleware('throttle:6,1');
    });

    Route::get('{provider}/redirect', [SocialAuthController::class, 'redirect'])
        ->whereIn('provider', ['google', 'facebook'])
        ->middleware('throttle:auth');

    Route::get('{provider}/callback', [SocialAuthController::class, 'callback'])
        ->whereIn('provider', ['google', 'facebook'])
        ->middleware('throttle:auth');

    Route::post('social/exchange', [SocialAuthController::class, 'exchange'])->middleware('throttle:auth');
});

Route::get('products', [ProductController::class, 'index']);
Route::get('products/{slug}', [ProductController::class, 'show']);
Route::get('catalog/filters', [CatalogController::class, 'filters']);

Route::middleware('auth:sanctum')->prefix('cart')->group(function () {
    Route::get('/', [CartController::class, 'show']);
    Route::post('items', [CartController::class, 'add']);
    Route::put('items/{productId}', [CartController::class, 'update'])->whereNumber('productId');
    Route::delete('items/{productId}', [CartController::class, 'remove'])->whereNumber('productId');
    Route::delete('/', [CartController::class, 'clear']);
});

Route::middleware('auth:sanctum')->prefix('orders')->group(function () {
    Route::get('/', [OrderController::class, 'index']);
    Route::get('{order}', [OrderController::class, 'show'])->whereNumber('order');
    Route::post('/', [OrderController::class, 'store'])->middleware(['verified', 'throttle:10,1']);
    Route::post('{order}/cancel', [OrderController::class, 'cancel'])->whereNumber('order');
});

Route::middleware(['auth:sanctum', 'can:access-admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::apiResource('products', AdminProductController::class)
        ->whereNumber('product')
        ->withTrashed(['show']);
    Route::post('products/{product}/restore', [AdminProductController::class, 'restore'])
        ->whereNumber('product')->withTrashed()->name('products.restore');
    Route::post('products/{product}/stock', [AdminProductController::class, 'adjustStock'])
        ->whereNumber('product')->name('products.stock');

    Route::apiResource('categories', AdminCategoryController::class)->whereNumber('category');
    Route::apiResource('brands', AdminBrandController::class)->whereNumber('brand');

    Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [AdminOrderController::class, 'show'])
        ->whereNumber('order')->name('orders.show');
    Route::patch('orders/{order}/status', [AdminOrderController::class, 'updateStatus'])
        ->whereNumber('order')->name('orders.status');
});
