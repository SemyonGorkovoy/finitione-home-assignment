<?php

namespace App\Services\Discounts\Rules;

use App\Data\CartLine;
use App\Services\Discounts\DiscountRuleInterface;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Shared by rules that take a percentage off the line: they read their
 * settings through these helpers, which reject anything malformed, so a
 * badly entered deal is skipped instead of breaking checkout.
 */
abstract class PercentageDiscountRule implements DiscountRuleInterface
{
    /**
     * The settings' `percent` of the line's subtotal, rounded half-up to the
     * cent, or null when `percent` isn't a number above 0 and at most 100.
     *
     * @param  array<string, mixed>  $settings
     */
    protected function percentOff(CartLine $line, array $settings): ?BigDecimal
    {
        $percent = $settings['percent'] ?? null;

        if (! is_int($percent) && ! is_float($percent) && ! (is_string($percent) && is_numeric($percent))) {
            return null;
        }

        $percent = BigDecimal::of((string) $percent);

        if (! $percent->isPositive() || $percent->isGreaterThan(100)) {
            return null;
        }

        return $line->lineTotal()
            ->multipliedBy($percent)
            ->dividedBy(100, 2, RoundingMode::HalfUp);
    }

    /**
     * A whole number of at least 1 from the settings, or null.
     *
     * @param  array<string, mixed>  $settings
     */
    protected function positiveInt(array $settings, string $key): ?int
    {
        $value = $settings[$key] ?? null;

        return is_int($value) && $value >= 1 ? $value : null;
    }
}
