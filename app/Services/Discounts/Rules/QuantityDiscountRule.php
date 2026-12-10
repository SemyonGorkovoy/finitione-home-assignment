<?php

namespace App\Services\Discounts\Rules;

use App\Data\CartLine;
use App\Features\QuantityDiscounts;
use App\Services\Discounts\DiscountContext;
use Brick\Math\BigDecimal;

/**
 * A percentage off a line once its quantity reaches a threshold.
 * Settings: {"min_quantity": 5, "percent": 10}.
 */
final class QuantityDiscountRule extends PercentageDiscountRule
{
    public const string TYPE = 'quantity';

    public function type(): string
    {
        return self::TYPE;
    }

    public function feature(): string
    {
        return QuantityDiscounts::class;
    }

    public function discountFor(CartLine $line, array $settings, DiscountContext $context): ?BigDecimal
    {
        $minQuantity = $this->positiveInt($settings, 'min_quantity');

        if ($minQuantity === null || $line->quantity < $minQuantity) {
            return null;
        }

        return $this->percentOff($line, $settings);
    }
}
