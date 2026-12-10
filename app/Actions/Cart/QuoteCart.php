<?php

namespace App\Actions\Cart;

use App\Data\CartLine;
use App\Data\CartQuote;
use App\Models\Product;
use App\Models\User;
use App\Services\Discounts\DiscountEngine;
use App\Services\Pricing\LowestPriceResolver;
use Illuminate\Validation\ValidationException;

/**
 * Prices a cart without saving anything: each line goes to its product's
 * cheapest vendor, then takes the best discount it qualifies for. Checkout
 * prices the cart the same way before it writes the order.
 */
class QuoteCart
{
    public function __construct(
        private LowestPriceResolver $prices,
        private DiscountEngine $discounts,
    ) {}

    /**
     * @param  User|null  $customer  Null for a guest.
     * @param  list<array{product_id: int, quantity: int}>  $items  Validated cart items.
     *
     * @throws ValidationException When a product is unknown or has no offer
     *                             left, keyed by the line (items.N.product_id).
     */
    public function handle(?User $customer, array $items): CartQuote
    {
        $productIds = array_column($items, 'product_id');
        $products = Product::query()->findMany($productIds)->keyBy('id');
        $offers = $this->prices->cheapestOffers($productIds);

        $lines = [];
        $unavailable = [];

        foreach ($items as $index => $item) {
            $product = $products->get($item['product_id']);
            $offer = $offers->get($item['product_id']);

            // Keyed by the line, so the cart page shows it on that line.
            if ($product === null) {
                $unavailable["items.{$index}.product_id"] = 'This product is no longer available.';

                continue;
            }

            if ($offer === null) {
                $unavailable["items.{$index}.product_id"] = "{$product->name} is no longer sold by any vendor.";

                continue;
            }

            $lines[] = new CartLine($product, $offer, $item['quantity']);
        }

        if ($unavailable !== []) {
            throw ValidationException::withMessages($unavailable);
        }

        // Discounts come after the vendor is picked: the vendor is chosen on
        // list price, and the discount is a share of that price.
        $discounts = $this->discounts->bestDiscounts($lines, $customer);

        return new CartQuote(array_map(
            fn (CartLine $line, $discount) => $line->withDiscount($discount),
            $lines,
            $discounts,
        ));
    }
}
