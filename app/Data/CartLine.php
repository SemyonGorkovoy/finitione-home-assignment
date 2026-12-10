<?php

namespace App\Data;

use App\Models\Offer;
use App\Models\Product;
use Brick\Math\BigDecimal;

/**
 * One cart line, priced at the product's cheapest offer.
 *
 * Money is calculated with Brick\Math\BigDecimal, never with floats. PHP
 * floats are binary and can't hold most decimal amounts exactly
 * (0.1 + 0.2 is 0.30000000000000004), so float sums can drift by a cent.
 * BigDecimal stores an integer plus a scale ("21.50" is 2150 at scale 2),
 * so sums and products are exact, and any rounding must be asked for
 * explicitly. Laravel's decimal cast uses the same library.
 */
final readonly class CartLine
{
    /**
     * @param  Offer  $offer  The product's cheapest offer, with its vendor loaded.
     */
    public function __construct(
        public Product $product,
        public Offer $offer,
        public int $quantity,
    ) {}

    public function unitPrice(): BigDecimal
    {
        return BigDecimal::of($this->offer->price);
    }

    public function lineTotal(): BigDecimal
    {
        return $this->unitPrice()->multipliedBy($this->quantity);
    }
}
