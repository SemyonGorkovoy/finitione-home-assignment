<?php

namespace App\Http\Controllers\Api;

use App\Actions\Cart\QuoteCart;
use App\Http\Controllers\Controller;
use App\Http\Requests\CartRequest;
use App\Http\Resources\CartQuoteResource;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;

class CartQuoteController extends Controller
{
    /**
     * Price the browser's cart: vendor, price and discount per line, plus
     * the totals. Nothing is saved. Guests get a quote too, without the
     * discounts that depend on who the customer is.
     */
    public function __invoke(CartRequest $request, #[CurrentUser] ?User $user, QuoteCart $quoteCart): CartQuoteResource
    {
        return new CartQuoteResource($quoteCart->handle($user, $request->items()));
    }
}
