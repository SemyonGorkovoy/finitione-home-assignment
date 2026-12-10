<?php

namespace App\Data;

use Brick\Math\BigDecimal;

/**
 * A priced cart: each line at its cheapest vendor with its best discount,
 * plus the totals.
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

    /**
     * The lines' prices before discounts.
     */
    public function subtotal(): BigDecimal
    {
        return $this->sum(fn (CartLine $line) => $line->subtotal());
    }

    public function discountTotal(): BigDecimal
    {
        return $this->sum(fn (CartLine $line) => $line->discountAmount());
    }

    /**
     * What the customer pays: subtotal minus discounts.
     */
    public function total(): BigDecimal
    {
        return $this->sum(fn (CartLine $line) => $line->lineTotal());
    }

    /**
     * @param  callable(CartLine): BigDecimal  $amount
     */
    private function sum(callable $amount): BigDecimal
    {
        return BigDecimal::sum(BigDecimal::zero(), ...array_map($amount, $this->lines));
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
