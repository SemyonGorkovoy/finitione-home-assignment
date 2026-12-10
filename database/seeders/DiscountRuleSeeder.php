<?php

namespace Database\Seeders;

use App\Models\DiscountRule;
use App\Models\ProductCategory;
use App\Services\Discounts\Rules\CategoryDiscountRule;
use App\Services\Discounts\Rules\LoyaltyCustomerDiscountRule;
use App\Services\Discounts\Rules\QuantityDiscountRule;
use Illuminate\Database\Seeder;

/**
 * Seeds one demo deal per kind of discount. Discounts don't stack, so a
 * loyal customer buying kitchen items gets the kitchen 10%, not 10% + 5%.
 * Runs after CatalogSeeder, which creates the category. Re-running updates
 * the deals in place, matched by name.
 */
class DiscountRuleSeeder extends Seeder
{
    public function run(): void
    {
        $kitchen = ProductCategory::query()->where('name', 'Home & Kitchen')->first();

        if ($kitchen !== null) {
            $this->deal(CategoryDiscountRule::TYPE, '10% off Home & Kitchen', [
                'category_id' => $kitchen->id,
                'percent' => 10,
            ]);
        }

        $this->deal(QuantityDiscountRule::TYPE, 'Buy 5 or more, save 15%', [
            'min_quantity' => 5,
            'percent' => 15,
        ]);

        $this->deal(LoyaltyCustomerDiscountRule::TYPE, 'Loyal customer 5%', [
            'min_orders' => 3,
            'percent' => 5,
        ]);
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function deal(string $type, string $name, array $settings): void
    {
        DiscountRule::query()->updateOrCreate(
            ['name' => $name],
            ['type' => $type, 'settings' => $settings, 'active' => true],
        );
    }
}
