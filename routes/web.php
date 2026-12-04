<?php

declare(strict_types=1);

use App\Http\Controllers\HealthCheckController;
use App\Http\Controllers\Web\CartController;
use App\Http\Controllers\Web\CartItemViewController;
use App\Http\Controllers\Web\CartViewController;
use App\Http\Controllers\Web\CatalogController;
use App\Http\Controllers\Web\CategoryController;
use App\Http\Controllers\Web\CategoryViewController;
use App\Http\Controllers\Web\CustomerViewController;
use App\Http\Controllers\Web\OrderController;
use App\Http\Controllers\Web\OrderItemViewController;
use App\Http\Controllers\Web\OrderViewController;
use App\Http\Controllers\Web\ProductController;
use App\Http\Controllers\Web\ProductVariantController;
use App\Http\Controllers\Web\SentryDiagnosticController;
use App\Http\Controllers\Web\VariantViewController;
use App\Http\Controllers\Web\WebAuthController;
use Illuminate\Support\Facades\Route;

// Головна сторінка
Route::view('/', 'home')->name('home');

// Перевірка стану вебзастосунку
Route::get('/health', HealthCheckController::class)->name('health');
Route::get('/diagnostics/sentry', SentryDiagnosticController::class)
    ->middleware(['auth', 'throttle:3,1'])->name('diagnostics.sentry');

// Existing JSON URLs and names use resource declarations without Blade actions.
Route::apiResource('products', ProductController::class)->only(['index', 'show'])
    ->missing([ProductController::class, 'missing']);
Route::apiResource('products', ProductController::class)->only(['store', 'update', 'destroy'])->middleware('product.access');
Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
Route::apiResource('categories', CategoryController::class)->only(['store', 'update', 'destroy'])->middleware('auth');
Route::apiResource('variants', ProductVariantController::class)->only(['index', 'show']);
Route::apiResource('variants', ProductVariantController::class)->only(['store', 'update'])->middleware('auth');
Route::patch('variants/{variant}/stock', [ProductVariantController::class, 'updateStock'])->middleware('auth')->name('variants.stock');

// Маршрути кошика
Route::middleware('auth')->prefix('cart')->name('cart.')->group(function () {
    Route::get('/', [CartController::class, 'index'])
        ->name('index');

    Route::post('/', [CartController::class, 'store'])
        ->name('store');

    Route::patch('/', [CartController::class, 'update'])
        ->name('update');
});

// Маршрути автентифікації
Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'token'])->name('login');
    Route::view('/register', 'auth.register')->name('register.form');

    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/register', [WebAuthController::class, 'register'])->name('register');
        Route::post('/login', [WebAuthController::class, 'login'])->name('login.submit');
    });
});

Route::post('/logout', [WebAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Маршрути замовлень
Route::middleware('auth')->prefix('orders')->name('orders.')->group(function () {
    Route::get('/', [OrderController::class, 'index'])
        ->name('index');

    Route::post('/', [OrderController::class, 'store'])
        ->name('store');

    Route::get('/{order}', [OrderController::class, 'show'])
        ->whereNumber('order')
        ->name('show');

    Route::patch('/{order}/status', [OrderController::class, 'updateStatus'])
        ->whereNumber('order')
        ->name('status');
});

// SSR-інтерфейс використовує ті самі моделі та зберігає попередні JSON-маршрути.
Route::resource('catalog', CatalogController::class)->parameters(['catalog' => 'record'])->middlewareFor(['create', 'edit', 'update', 'destroy'], 'auth');
Route::prefix('ui')->name('ui.')->group(function () {
    Route::resource('categories', CategoryViewController::class)->parameters(['categories' => 'record'])->middlewareFor(['create', 'edit', 'update', 'destroy'], 'auth');
    Route::resource('variants', VariantViewController::class)->parameters(['variants' => 'record'])->middlewareFor(['create', 'edit', 'update', 'destroy'], 'auth');
    Route::middleware('auth')->group(function () {
        Route::resource('customers', CustomerViewController::class)->parameters(['customers' => 'record']);
        Route::resource('carts', CartViewController::class)->parameters(['carts' => 'record']);
        Route::resource('cart-items', CartItemViewController::class)->parameters(['cart-items' => 'record']);
        Route::resource('orders', OrderViewController::class)->parameters(['orders' => 'record']);
        Route::resource('order-items', OrderItemViewController::class)->parameters(['order-items' => 'record']);
    });
});
