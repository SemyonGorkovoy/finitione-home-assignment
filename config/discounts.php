<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Discount feature flags: the default for each kind of rule
    |--------------------------------------------------------------------------
    |
    | Each kind of discount rule is behind a Laravel Pennant feature flag
    | (app/Features). These are the values a customer gets the first time
    | their flag is checked; Pennant then stores it per customer, and it can
    | be switched for one customer with Feature::for($user)->deactivate(...).
    |
    | To change a default for customers who already have a stored value too,
    | change it here and run `php artisan pennant:purge <flag-name>`.
    |
    */

    'flags' => [
        'category' => (bool) env('DISCOUNTS_CATEGORY_ENABLED', true),
        'quantity' => (bool) env('DISCOUNTS_QUANTITY_ENABLED', true),
        'loyalty' => (bool) env('DISCOUNTS_LOYALTY_ENABLED', true),
    ],

];
