<?php

namespace App\Features;

use App\Models\User;
use Laravel\Pennant\Attributes\Name;

/**
 * Switches quantity discounts (QuantityDiscountRule) on or off, per customer. Guests share one value.
 *
 * A customer starts with config('discounts.flags.quantity'), which is on unless
 * DISCOUNTS_QUANTITY_ENABLED=false. Switch one customer with
 * Feature::for($user)->deactivate(QuantityDiscounts::class). To apply a changed default
 * to everyone, run `php artisan pennant:purge quantity-discounts`.
 */
#[Name('quantity-discounts')]
class QuantityDiscounts
{
    /**
     * The value for a customer whose flag hasn't been stored yet.
     */
    public function resolve(?User $user): bool
    {
        return (bool) config('discounts.flags.quantity', true);
    }
}
