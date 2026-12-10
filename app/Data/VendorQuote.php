<?php

namespace App\Data;

use App\Models\Vendor;

/**
 * One vendor's share of a cart quote: the vendor that won these lines, and
 * the lines as a quote of their own. Checkout makes one sub-order of each.
 */
final readonly class VendorQuote
{
    public function __construct(
        public Vendor $vendor,
        public CartQuote $quote,
    ) {}
}
