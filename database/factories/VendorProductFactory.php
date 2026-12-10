<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Vendor;
use App\Models\VendorProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VendorProduct>
 */
class VendorProductFactory extends Factory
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
