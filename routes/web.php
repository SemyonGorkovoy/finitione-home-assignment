<?php

use App\Http\Controllers\OrderPageController;
use Illuminate\Support\Facades\Route;

/*
| The shop's screens. Each page loads its data from the JSON API in
| routes/api.php; these routes only render the React pages.
|
| Guests can browse, fill a cart and review it. Placing the order needs a
| login, which the pages offer in a dialog, so the guest never leaves.
*/
Route::redirect('/', '/shop')->name('home');

Route::inertia('shop', 'shop')->name('shop');
Route::inertia('cart', 'cart')->name('cart');
Route::inertia('checkout', 'checkout')->name('checkout');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('orders/{order}', OrderPageController::class)
        ->can('view', 'order')
        ->name('orders.show');
});

require __DIR__.'/settings.php';
