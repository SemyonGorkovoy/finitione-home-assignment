<?php

namespace App\Http\Controllers\Api;

use App\Actions\Cart\QuoteCart;
use App\Http\Controllers\Controller;
use App\Http\Requests\CartRequest;
use App\Http\Resources\CartQuoteResource;

class CartQuoteController extends Controller
{
    /**
     * Price the browser's cart: vendor and price per line, plus the total.
     * Nothing is saved.
     */
    public function __invoke(CartRequest $request, QuoteCart $quoteCart): CartQuoteResource
    {
        return new CartQuoteResource($quoteCart->handle($request->items()));
    }
}
