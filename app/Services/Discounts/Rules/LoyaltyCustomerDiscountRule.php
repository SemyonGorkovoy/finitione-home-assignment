<?php

namespace App\Services\Discounts\Rules;

use App\Data\CartLine;
use App\Features\LoyaltyDiscounts;
use App\Services\Discounts\DiscountContext;
use Brick\Math\BigDecimal;

/**
 * A percentage off every line for a customer who has placed enough orders
 * before. It applies per line, like the other rules, so each vendor's
 * sub-order carries its own share and nothing is split afterwards.
 * Settings: {"min_orders": 3, "percent": 5}.
 */
final class LoyaltyCustomerDiscountRule extends PercentageDiscountRule
{
    public const string TYPE = 'loyalty';

    public function type(): string
    {
        return self::TYPE;
    }

    public function feature(): string
    {
        return LoyaltyDiscounts::class;
    }

    public function discountFor(CartLine $line, array $settings, DiscountContext $context): ?BigDecimal
    {
        $minOrders = $this->positiveInt($settings, 'min_orders');

        if ($minOrders === null || $context->earlierOrderCount() < $minOrders) {
            return null;
        }

        return $this->percentOff($line, $settings);
    }
}
