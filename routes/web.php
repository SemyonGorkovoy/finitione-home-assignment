<?php

use App\Http\Controllers\OrderPageController;
use App\Http\Controllers\ShopPageController;
use Illuminate\Support\Facades\Route;

/*
| The shop's screens. The shop gets its products as an Inertia
| infinite-scroll prop; the other pages load their data from the JSON API
| in routes/api.php, and these routes only render them.
|
| Guests can browse, fill a cart and review it. Placing the order needs a
| login, which the pages offer in a dialog, so the guest never leaves.
*/
Route::redirect('/', '/shop')->name('home');

Route::get('shop', ShopPageController::class)->name('shop');
Route::inertia('cart', 'cart')->name('cart');
Route::inertia('checkout', 'checkout')->name('checkout');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('orders/{order}', OrderPageController::class)
        ->can('view', 'order')
        ->name('orders.show');
});

require __DIR__.'/settings.php';
