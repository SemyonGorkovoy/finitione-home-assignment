<?php

namespace App\Actions\Cart;

use App\Data\CartLine;
use App\Data\CartQuote;
use App\Models\Product;
use App\Services\Pricing\LowestPriceResolver;
use Illuminate\Validation\ValidationException;

/**
 * Prices a cart without saving anything: each line goes to its product's
 * cheapest vendor. Checkout prices the cart the same way before it writes
 * the order.
 */
class QuoteCart
{
    public function __construct(
        private LowestPriceResolver $prices,
    ) {}

    /**
     * @param  list<array{product_id: int, quantity: int}>  $items  Validated cart items.
     *
     * @throws ValidationException When a product has no offer left. The error
     *                             is keyed by the line (items.N.product_id) and
     *                             names the product.
     */
    public function handle(array $items): CartQuote
    {
        $productIds = array_column($items, 'product_id');
        $products = Product::query()->findMany($productIds)->keyBy('id');
        $offers = $this->prices->cheapestOffers($productIds);

        $lines = [];
        $unavailable = [];

        foreach ($items as $index => $item) {
            $product = $products->get($item['product_id']);
            $offer = $offers->get($item['product_id']);

            if ($product === null || $offer === null) {
                $name = $product->name ?? "Product {$item['product_id']}";
                $unavailable["items.{$index}.product_id"] = "{$name} is no longer sold by any vendor.";

                continue;
            }

            $lines[] = new CartLine($product, $offer, $item['quantity']);
        }

        if ($unavailable !== []) {
            throw ValidationException::withMessages($unavailable);
        }

        return new CartQuote($lines);
    }
}
