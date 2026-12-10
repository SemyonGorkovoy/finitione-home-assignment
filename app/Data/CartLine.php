<?php

namespace App\Data;

use App\Models\Offer;
use App\Models\Product;
use App\Services\Discounts\AppliedDiscount;
use Brick\Math\BigDecimal;

/**
 * One cart line, priced at the product's cheapest offer, with the best
 * discount it qualifies for (at most one: discounts don't stack).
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
        public ?AppliedDiscount $discount = null,
    ) {}

    public function withDiscount(?AppliedDiscount $discount): self
    {
        return new self($this->product, $this->offer, $this->quantity, $discount);
    }

    public function unitPrice(): BigDecimal
    {
        return BigDecimal::of($this->offer->price);
    }

    /**
     * Unit price × quantity, before any discount.
     */
    public function subtotal(): BigDecimal
    {
        return $this->unitPrice()->multipliedBy($this->quantity);
    }

    public function discountAmount(): BigDecimal
    {
        return $this->discount->amount ?? BigDecimal::zero();
    }

    /**
     * What the customer pays for the line: subtotal minus discount.
     */
    public function lineTotal(): BigDecimal
    {
        return $this->subtotal()->minus($this->discountAmount());
    }
}
