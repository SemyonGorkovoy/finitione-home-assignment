<?php

use App\Http\Controllers\Api\CartQuoteController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

/*
| JSON API for the shop's React screens. Authenticated with the user's
| login session through Sanctum (see statefulApi() in bootstrap/app.php).
*/
Route::middleware('auth:sanctum')->name('api.')->group(function () {
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::post('/cart/quote', CartQuoteController::class)->name('cart.quote');
    Route::post('/checkout', CheckoutController::class)->name('checkout');
    Route::get('/orders/{order}', [OrderController::class, 'show'])
        ->can('view', 'order')
        ->name('orders.show');
});
