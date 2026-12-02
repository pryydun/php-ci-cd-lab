<?php

declare(strict_types=1);

use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductVariantController;
use App\Http\Controllers\Web\CartItemViewController;
use App\Http\Controllers\Web\CartViewController;
use App\Http\Controllers\Web\CatalogController;
use App\Http\Controllers\Web\CategoryViewController;
use App\Http\Controllers\Web\CustomerViewController;
use App\Http\Controllers\Web\OrderItemViewController;
use App\Http\Controllers\Web\OrderViewController;
use App\Http\Controllers\Web\VariantViewController;
use App\Http\Controllers\WebAuthController;
use Illuminate\Support\Facades\Route;

// Головна сторінка
Route::view('/', 'home')->name('home');

// Перевірка стану вебзастосунку
Route::get('/health', HealthController::class)->name('health');

// Маршрути товарів
Route::prefix('products')->name('products.')->group(function () {
    Route::get('/', [ProductController::class, 'index'])
        ->name('index');

    Route::get('/{id}', [ProductController::class, 'show'])
        ->whereNumber('id')
        ->name('show');

    Route::middleware('product.access')->group(function () {
        Route::post('/', [ProductController::class, 'store'])
            ->name('store');

        Route::patch('/{id}', [ProductController::class, 'update'])
            ->whereNumber('id')
            ->name('update');

        Route::delete('/{id}', [ProductController::class, 'destroy'])
            ->whereNumber('id')
            ->name('destroy');
    });
});

// Маршрути категорій
Route::prefix('categories')->name('categories.')->group(function () {
    Route::get('/', [CategoryController::class, 'index'])
        ->name('index');

    Route::get('/{id}', [CategoryController::class, 'show'])
        ->whereNumber('id')
        ->name('show');

    Route::middleware('auth')->group(function () {
        Route::post('/', [CategoryController::class, 'store'])
            ->name('store');

        Route::patch('/{id}', [CategoryController::class, 'update'])
            ->whereNumber('id')
            ->name('update');

        Route::delete('/{id}', [CategoryController::class, 'destroy'])
            ->whereNumber('id')
            ->name('destroy');
    });
});

// Маршрути варіантів товарів
Route::prefix('variants')->name('variants.')->group(function () {
    Route::get('/', [ProductVariantController::class, 'index'])
        ->name('index');

    Route::get('/{id}', [ProductVariantController::class, 'show'])
        ->whereNumber('id')
        ->name('show');

    Route::middleware('auth')->group(function () {
        Route::post('/', [ProductVariantController::class, 'store'])
            ->name('store');

        Route::patch('/{id}', [ProductVariantController::class, 'update'])
            ->whereNumber('id')
            ->name('update');

        Route::patch('/{id}/stock', [ProductVariantController::class, 'updateStock'])
            ->whereNumber('id')
            ->name('stock');
    });
});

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

    Route::get('/{id}', [OrderController::class, 'show'])
        ->whereNumber('id')
        ->name('show');

    Route::patch('/{id}/status', [OrderController::class, 'updateStatus'])
        ->whereNumber('id')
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
