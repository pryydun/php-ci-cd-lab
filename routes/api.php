<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartApiController;
use App\Http\Controllers\Api\CartItemApiController;
use App\Http\Controllers\Api\CategoryApiController;
use App\Http\Controllers\Api\CustomerApiController;
use App\Http\Controllers\Api\OrderApiController;
use App\Http\Controllers\Api\OrderItemApiController;
use App\Http\Controllers\Api\ProductApiController;
use App\Http\Controllers\Api\VariantApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('register', [AuthController::class, 'register'])->name('register');
        Route::post('login', [AuthController::class, 'login'])->name('login');
    });
    foreach (['products' => ProductApiController::class, 'categories' => CategoryApiController::class, 'variants' => VariantApiController::class] as $name => $controller) {
        Route::apiResource($name, $controller)->only(['index', 'show']);
        Route::apiResource($name, $controller)->except(['index', 'show'])->middleware('auth:sanctum');
    }
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::apiResource('customers', CustomerApiController::class);
        Route::apiResource('carts', CartApiController::class);
        Route::apiResource('cart-items', CartItemApiController::class)->parameters(['cart-items' => 'cartItem']);
        Route::apiResource('orders', OrderApiController::class);
        Route::apiResource('order-items', OrderItemApiController::class)->parameters(['order-items' => 'orderItem']);
    });
});
