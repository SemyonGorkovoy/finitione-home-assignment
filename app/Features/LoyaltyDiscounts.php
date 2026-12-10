<?php

namespace App\Features;

use App\Models\User;
use Laravel\Pennant\Attributes\Name;

/**
 * Switches loyalty discounts (LoyaltyCustomerDiscountRule) on or off, per customer.
 * On by default. Turn it off for everyone with
 * Feature::deactivateForEveryone(LoyaltyDiscounts::class).
 */
#[Name('loyalty-discounts')]
class LoyaltyDiscounts
{
    /**
     * The value for a customer whose flag hasn't been set yet.
     */
    public function resolve(User $user): bool
    {
        return true;
    }
}
