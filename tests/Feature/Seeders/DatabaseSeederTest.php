<?php

use App\Models\DiscountRule;
use App\Models\Offer;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;

test('running the database seeder twice does not fail or duplicate rows', function () {
    $this->seed();
    $this->seed();

    expect(User::query()->where('email', 'test@example.com')->count())->toBe(1)
        ->and(Vendor::count())->toBe(4)
        ->and(Product::count())->toBe(12)
        ->and(Offer::count())->toBe(24)
        ->and(DiscountRule::count())->toBe(3);
});
