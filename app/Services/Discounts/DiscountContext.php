<?php

namespace App\Services\Discounts;

use App\Models\User;

/**
 * What rules may know about the customer, shared by every line of one cart.
 * Anything that needs a query is loaded on first use and then kept, so it
 * costs one query per cart at most, and none when no rule asks.
 */
final class DiscountContext
{
    private ?int $earlierOrderCount = null;

    public function __construct(
        public readonly User $customer,
    ) {}

    /**
     * Orders the customer placed before this cart. Checkout prices the cart
     * before it creates the new order, so that order is never counted.
     */
    public function earlierOrderCount(): int
    {
        return $this->earlierOrderCount ??= $this->customer->orders()->count();
    }
}
