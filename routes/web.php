<?php

use App\Http\Controllers\OrderPageController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

/*
| The shop's screens. Each page loads its data from the JSON API in
| routes/api.php; these routes only render the React pages.
*/
Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('shop', 'shop')->name('shop');
    Route::inertia('cart', 'cart')->name('cart');
    Route::inertia('checkout', 'checkout')->name('checkout');
    Route::get('orders/{order}', OrderPageController::class)
        ->can('view', 'order')
        ->name('orders.show');
});

require __DIR__.'/settings.php';
