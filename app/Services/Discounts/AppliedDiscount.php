<?php

namespace App\Services\Discounts;

use App\Models\DiscountRule;
use Brick\Math\BigDecimal;

/**
 * The discount a cart line gets: the deal that gave it, and the amount off,
 * in cents (scale 2) and never more than the line's subtotal.
 */
final readonly class AppliedDiscount
{
    public function __construct(
        public DiscountRule $deal,
        public BigDecimal $amount,
    ) {}
}
