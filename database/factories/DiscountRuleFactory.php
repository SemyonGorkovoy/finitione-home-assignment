<?php

namespace Database\Factories;

use App\Models\DiscountRule;
use App\Models\ProductCategory;
use App\Services\Discounts\Rules\CategoryDiscountRule;
use App\Services\Discounts\Rules\LoyaltyCustomerDiscountRule;
use App\Services\Discounts\Rules\QuantityDiscountRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DiscountRule>
 */
class DiscountRuleFactory extends Factory
{
    /**
     * Define the model's default state: 10% off 5 or more of a product.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => QuantityDiscountRule::TYPE,
            'name' => 'Buy 5 or more, save 10%',
            'settings' => ['min_quantity' => 5, 'percent' => 10],
            'active' => true,
        ];
    }

    public function category(ProductCategory $category, int|string $percent = 10): static
    {
        return $this->state([
            'type' => CategoryDiscountRule::TYPE,
            'name' => "{$percent}% off {$category->name}",
            'settings' => ['category_id' => $category->id, 'percent' => $percent],
        ]);
    }

    public function quantity(int $minQuantity, int|string $percent = 10): static
    {
        return $this->state([
            'type' => QuantityDiscountRule::TYPE,
            'name' => "Buy {$minQuantity} or more, save {$percent}%",
            'settings' => ['min_quantity' => $minQuantity, 'percent' => $percent],
        ]);
    }

    public function loyalty(int $minOrders, int|string $percent = 5): static
    {
        return $this->state([
            'type' => LoyaltyCustomerDiscountRule::TYPE,
            'name' => "Loyal customer {$percent}%",
            'settings' => ['min_orders' => $minOrders, 'percent' => $percent],
        ]);
    }

    public function inactive(): static
    {
        return $this->state(['active' => false]);
    }
}
