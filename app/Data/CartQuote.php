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

    /**
     * The lines split by winning vendor: each vendor's lines as a quote of
     * their own, keyed by vendor id. Vendors come in the order they first
     * appear in the cart.
     *
     * @return array<int, CartQuote>
     */
    public function byVendor(): array
    {
        $groups = [];

        foreach ($this->lines as $line) {
            $groups[$line->offer->vendor_id][] = $line;
        }

        return array_map(fn (array $lines) => new self($lines), $groups);
    }
}
