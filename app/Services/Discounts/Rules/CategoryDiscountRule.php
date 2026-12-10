<?php

namespace App\Services\Discounts\Rules;

use App\Data\CartLine;
use App\Features\CategoryDiscounts;
use App\Services\Discounts\DiscountContext;
use Brick\Math\BigDecimal;

/**
 * A percentage off every line whose product is in one category.
 * Settings: {"category_id": 3, "percent": 10}.
 */
final class CategoryDiscountRule extends PercentageDiscountRule
{
    public const string TYPE = 'category';

    public function type(): string
    {
        return self::TYPE;
    }

    public function feature(): string
    {
        return CategoryDiscounts::class;
    }

    public function discountFor(CartLine $line, array $settings, DiscountContext $context): ?BigDecimal
    {
        $categoryId = $this->positiveInt($settings, 'category_id');

        if ($categoryId === null || $line->product->product_category_id !== $categoryId) {
            return null;
        }

        return $this->percentOff($line, $settings);
    }
}
