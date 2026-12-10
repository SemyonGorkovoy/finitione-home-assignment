<?php

namespace App\Features;

use App\Models\User;
use Laravel\Pennant\Attributes\Name;

/**
 * Switches category discounts (CategoryDiscountRule) on or off, per customer. Guests share one value.
 *
 * A customer starts with config('discounts.flags.category'), which is on unless
 * DISCOUNTS_CATEGORY_ENABLED=false. Switch one customer with
 * Feature::for($user)->deactivate(CategoryDiscounts::class). To apply a changed default
 * to everyone, run `php artisan pennant:purge category-discounts`.
 */
#[Name('category-discounts')]
class CategoryDiscounts
{
    /**
     * The value for a customer whose flag hasn't been stored yet.
     */
    public function resolve(?User $user): bool
    {
        return (bool) config('discounts.flags.category', true);
    }
}
