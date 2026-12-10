<?php

use App\Http\Controllers\Api\CartQuoteController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

/*
| JSON API for the shop's React screens. A logged-in customer is recognised
| by their login session through Sanctum (see statefulApi() in
| bootstrap/app.php), on the public routes too.
*/
Route::name('api.')->group(function () {
    // Public, so guests can browse and price a cart. Rate-limited because
    // the cart re-quotes after every change.
    Route::middleware('throttle:120,1')->group(function () {
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/cart/quote', CartQuoteController::class)->name('cart.quote');
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/checkout', CheckoutController::class)->name('checkout');
        Route::get('/orders/{order}', [OrderController::class, 'show'])
            ->can('view', 'order')
            ->name('orders.show');
    });
});
