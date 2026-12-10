<?php

namespace App\Http\Resources\Concerns;

use App\Support\Money;
use Brick\Math\BigDecimal;

/**
 * A `discount_total` is null when nothing was discounted, like a line's
 * `discount`, so clients check for null instead of comparing amounts.
 */
trait PresentsDiscountTotal
{
    protected function discountTotal(BigDecimal|string $amount): ?string
    {
        $amount = BigDecimal::of($amount);

        return $amount->isZero() ? null : Money::format($amount);
    }
}
