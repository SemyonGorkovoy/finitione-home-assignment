<?php

namespace App\Support;

use Brick\Math\BigDecimal;

/**
 * Money leaves the app (into the database and the API) as a decimal string
 * with exactly two places, e.g. "21.50": never a float, never "21.5".
 */
final class Money
{
    /**
     * Throws if the amount has more than two decimal places, instead of
     * rounding it silently: amounts are rounded where they are calculated.
     */
    public static function format(BigDecimal|string $amount): string
    {
        return (string) BigDecimal::of($amount)->toScale(2);
    }
}
