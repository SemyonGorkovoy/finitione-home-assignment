<?php

namespace App\Features;

use App\Models\User;
use Laravel\Pennant\Attributes\Name;

/**
 * Switches quantity discounts (QuantityDiscountRule) on or off, per customer.
 * On by default. Turn it off for everyone with
 * Feature::deactivateForEveryone(QuantityDiscounts::class).
 */
#[Name('quantity-discounts')]
class QuantityDiscounts
{
    /**
     * The value for a customer whose flag hasn't been set yet.
     */
    public function resolve(User $user): bool
    {
        return true;
    }
}
