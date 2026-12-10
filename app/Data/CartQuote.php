<?php

namespace App\Data;

use Brick\Math\BigDecimal;

/**
 * A priced cart: each line at its cheapest vendor, plus the total.
 *
 * Amounts are exact BigDecimals, never floats (see CartLine for why).
 */
final readonly class CartQuote
{
    /**
     * @param  list<CartLine>  $lines  In the cart's order.
     */
    public function __construct(
        public array $lines,
    ) {}

    public function total(): BigDecimal
    {
        return BigDecimal::sum(
            BigDecimal::zero(),
            ...array_map(fn (CartLine $line) => $line->lineTotal(), $this->lines),
        );
    }
}
