<?php

namespace App\Services\Discounts;

use App\Data\CartLine;
use Brick\Math\BigDecimal;

/**
 * A kind of discount. Each deal in the discount_rules table names one by its
 * type(); the rule decides whether the deal applies to a cart line and how
 * much it takes off.
 *
 * Rules are tagged 'discount-rules' in AppServiceProvider, and DiscountEngine
 * receives them all from the container. A new kind of discount is a new
 * class plus one tag entry; order processing doesn't change.
 */
interface DiscountRuleInterface
{
    /**
     * The deal type this rule evaluates, as stored in discount_rules.type.
     */
    public function type(): string;

    /**
     * The Pennant feature that switches this rule on or off per customer.
     *
     * @return class-string
     */
    public function feature(): string;

    /**
     * What one deal of this type takes off one line, or null when it doesn't
     * apply or its settings are invalid.
     *
     * Rules work in memory and never query the database; what they need
     * about the customer comes from the context.
     *
     * @param  array<string, mixed>  $settings  The deal's settings.
     */
    public function discountFor(CartLine $line, array $settings, DiscountContext $context): ?BigDecimal;
}
