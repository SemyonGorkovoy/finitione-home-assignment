<?php

namespace App\Features;

use App\Models\User;
use Laravel\Pennant\Attributes\Name;

/**
 * Switches category discounts (CategoryDiscountRule) on or off, per customer.
 * On by default. Turn it off for everyone with
 * Feature::deactivateForEveryone(CategoryDiscounts::class).
 */
#[Name('category-discounts')]
class CategoryDiscounts
{
    /**
     * The value for a customer whose flag hasn't been set yet.
     */
    public function resolve(User $user): bool
    {
        return true;
    }
}
