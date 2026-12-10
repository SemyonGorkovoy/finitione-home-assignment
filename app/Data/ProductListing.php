<?php

namespace App\Data;

use App\Models\Offer;
use App\Models\Product;

/**
 * A product as the shop lists it: shown with its cheapest offer only.
 */
final readonly class ProductListing
{
    public function __construct(
        public Product $product,
        public Offer $cheapestOffer,
        public int $otherVendorsCount,
    ) {}
}
