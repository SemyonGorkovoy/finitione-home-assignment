<?php

use App\Http\Controllers\Api\CartQuoteController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

/*
| JSON API for the shop's React screens. Authenticated with the user's
| login session through Sanctum (see statefulApi() in bootstrap/app.php).
*/
Route::middleware('auth:sanctum')->name('api.')->group(function () {
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::post('/cart/quote', CartQuoteController::class)->name('cart.quote');
});
