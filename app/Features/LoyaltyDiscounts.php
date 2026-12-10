<?php

namespace App\Features;

use App\Models\User;
use Laravel\Pennant\Attributes\Name;

/**
 * Switches loyalty discounts (LoyaltyCustomerDiscountRule) on or off, per customer. Guests share one value.
 *
 * A customer starts with config('discounts.flags.loyalty'), which is on unless
 * DISCOUNTS_LOYALTY_ENABLED=false. Switch one customer with
 * Feature::for($user)->deactivate(LoyaltyDiscounts::class). To apply a changed default
 * to everyone, run `php artisan pennant:purge loyalty-discounts`.
 */
#[Name('loyalty-discounts')]
class LoyaltyDiscounts
{
    /**
     * The value for a customer whose flag hasn't been stored yet.
     */
    public function resolve(?User $user): bool
    {
        return (bool) config('discounts.flags.loyalty', true);
    }
}
