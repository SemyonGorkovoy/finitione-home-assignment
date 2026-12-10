<?php

namespace App\Data;

use App\Models\Product;
use App\Models\VendorProduct;

/**
 * A product as the shop lists it: shown with its cheapest offer only.
 */
final readonly class ProductListing
{
    public function __construct(
        public Product $product,
        public VendorProduct $cheapestOffer,
        public int $otherVendorsCount,
    ) {}
}
