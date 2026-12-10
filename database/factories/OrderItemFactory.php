<?php

namespace Database\Factories;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SubOrder;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $unitPrice = number_format(fake()->randomFloat(2, 1, 500), 2, '.', '');
        $quantity = fake()->numberBetween(1, 5);

        return [
            'sub_order_id' => SubOrder::factory(),
            'product_id' => Product::factory(),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'line_total' => (string) BigDecimal::of($unitPrice)->multipliedBy($quantity),
            'discount_rule_id' => null,
            'discount_name' => null,
            'discount_amount' => '0.00',
        ];
    }
}
