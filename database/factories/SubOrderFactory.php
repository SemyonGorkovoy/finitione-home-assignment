<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\SubOrder;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubOrder>
 */
class SubOrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'vendor_id' => Vendor::factory(),
            'total' => number_format(fake()->randomFloat(2, 1, 500), 2, '.', ''),
            'discount_total' => '0.00',
            'notified_at' => null,
        ];
    }
}
