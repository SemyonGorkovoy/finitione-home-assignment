<?php

namespace Database\Factories;

use App\Models\Offer;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Offer>
 */
class OfferFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vendor_id' => Vendor::factory(),
            'product_id' => Product::factory(),
            'price' => number_format(fake()->randomFloat(2, 1, 500), 2, '.', ''),
        ];
    }
}
