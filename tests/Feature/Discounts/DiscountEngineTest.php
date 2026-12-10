<?php

use App\Data\CartLine;
use App\Features\CategoryDiscounts;
use App\Features\LoyaltyDiscounts;
use App\Models\DiscountRule;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\Discounts\AppliedDiscount;
use App\Services\Discounts\DiscountContext;
use App\Services\Discounts\DiscountEngine;
use App\Services\Discounts\DiscountRuleInterface;
use App\Services\Discounts\Rules\CategoryDiscountRule;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Laravel\Pennant\Feature;

/** A kind of discount the app doesn't have: a fixed amount off every line. */
final class FlatAmountTestRule implements DiscountRuleInterface
{
    public function type(): string
    {
        return 'flat';
    }

    public function feature(): string
    {
        return FlatAmountTestDiscounts::class;
    }

    public function discountFor(CartLine $line, array $settings, DiscountContext $context): ?BigDecimal
    {
        return BigDecimal::of($settings['amount']);
    }
}

final class FlatAmountTestDiscounts
{
    public function resolve(User $user): bool
    {
        return true;
    }
}

function cartLine(Product $product, string $price, int $quantity = 1): CartLine
{
    $offer = Offer::factory()->for($product)->create(['price' => $price])->load('vendor');

    return new CartLine($product, $offer, $quantity);
}

/**
 * @param  list<CartLine>  $lines
 * @return list<AppliedDiscount|null>
 */
function bestDiscounts(array $lines, ?User $customer = null): array
{
    return app(DiscountEngine::class)->bestDiscounts($lines, $customer ?? User::factory()->create());
}

test('a category deal takes its percentage off lines in that category only', function () {
    $kitchen = ProductCategory::factory()->create(['name' => 'Home & Kitchen']);
    $deal = DiscountRule::factory()->category($kitchen, 10)->create();

    [$press, $mat] = bestDiscounts([
        cartLine(Product::factory()->for($kitchen, 'category')->create(), '27.40', 2),
        cartLine(Product::factory()->create(), '18.49'),
    ]);

    expect($press->deal->id)->toBe($deal->id)
        ->and((string) $press->amount)->toBe('5.48')
        ->and($mat)->toBeNull();
});

test('a quantity deal applies once the line reaches its threshold', function () {
    DiscountRule::factory()->quantity(5, 15)->create();

    [$four, $five] = bestDiscounts([
        cartLine(Product::factory()->create(), '10.00', 4),
        cartLine(Product::factory()->create(), '10.00', 5),
    ]);

    expect($four)->toBeNull()
        ->and((string) $five->amount)->toBe('7.50');
});

test('a loyalty deal applies from the customer\'s third earlier order', function () {
    DiscountRule::factory()->loyalty(3, 5)->create();
    $customer = User::factory()->create();
    $product = Product::factory()->create();

    Order::factory()->for($customer)->count(2)->create();
    expect(bestDiscounts([cartLine($product, '20.00')], $customer)[0])->toBeNull();

    Order::factory()->for($customer)->create();
    expect((string) bestDiscounts([cartLine($product, '20.00')], $customer)[0]->amount)->toBe('1.00');
});

test('each line takes only its best discount, never several', function () {
    $kitchen = ProductCategory::factory()->create();
    $category = DiscountRule::factory()->category($kitchen, 10)->create();
    $quantity = DiscountRule::factory()->quantity(5, 15)->create();
    $loyalty = DiscountRule::factory()->loyalty(1, 5)->create();
    $customer = User::factory()->create();
    Order::factory()->for($customer)->create();

    [$bulkKnives, $oneKnife, $oneBook] = bestDiscounts([
        cartLine(Product::factory()->for($kitchen, 'category')->create(), '10.00', 5),
        cartLine(Product::factory()->for($kitchen, 'category')->create(), '10.00'),
        cartLine(Product::factory()->create(), '10.00'),
    ], $customer);

    expect($bulkKnives->deal->id)->toBe($quantity->id)
        ->and((string) $bulkKnives->amount)->toBe('7.50')
        ->and($oneKnife->deal->id)->toBe($category->id)
        ->and((string) $oneKnife->amount)->toBe('1.00')
        ->and($oneBook->deal->id)->toBe($loyalty->id)
        ->and((string) $oneBook->amount)->toBe('0.50');
});

test('a tie goes to the deal with the lowest id', function () {
    $category = ProductCategory::factory()->create();
    $first = DiscountRule::factory()->category($category, 10)->create();
    DiscountRule::factory()->quantity(1, 10)->create();

    $discount = bestDiscounts([cartLine(Product::factory()->for($category, 'category')->create(), '10.00')])[0];

    expect($discount->deal->id)->toBe($first->id);
});

test('amounts are rounded half-up to the cent', function (string $price, string $expected) {
    DiscountRule::factory()->quantity(1, 10)->create();

    $discount = bestDiscounts([cartLine(Product::factory()->create(), $price)])[0];

    expect((string) $discount->amount)->toBe($expected);
})->with([
    '0.025 rounds up' => ['0.25', '0.03'],
    '0.024 rounds down' => ['0.24', '0.02'],
    '99.999 rounds up to a whole dollar' => ['999.99', '100.00'],
]);

test('a fractional percentage is allowed', function () {
    DiscountRule::factory()->quantity(1, '7.5')->create();

    $discount = bestDiscounts([cartLine(Product::factory()->create(), '20.00')])[0];

    expect((string) $discount->amount)->toBe('1.50');
});

test('inactive, unknown and malformed deals are skipped', function (array $attributes) {
    DiscountRule::factory()->create($attributes);

    expect(bestDiscounts([cartLine(Product::factory()->create(), '10.00', 10)])[0])->toBeNull();
})->with([
    'inactive' => [['active' => false]],
    'unknown type' => [['type' => 'bogus']],
    'percent of zero' => [['settings' => ['min_quantity' => 1, 'percent' => 0]]],
    'percent over 100' => [['settings' => ['min_quantity' => 1, 'percent' => 101]]],
    'percent is not a number' => [['settings' => ['min_quantity' => 1, 'percent' => 'ten']]],
    'missing percent' => [['settings' => ['min_quantity' => 1]]],
    'threshold of zero' => [['settings' => ['min_quantity' => 0, 'percent' => 10]]],
    'category deal without a category' => [['type' => CategoryDiscountRule::TYPE, 'settings' => ['percent' => 10]]],
]);

test('a rule switched off by its feature flag gives no discount', function () {
    $category = ProductCategory::factory()->create();
    $categoryDeal = DiscountRule::factory()->category($category, 5)->create();
    DiscountRule::factory()->loyalty(1, 20)->create();
    $customer = User::factory()->create();
    Order::factory()->for($customer)->create();
    $line = cartLine(Product::factory()->for($category, 'category')->create(), '10.00');

    expect((string) bestDiscounts([$line], $customer)[0]->amount)->toBe('2.00');

    Feature::for($customer)->deactivate(LoyaltyDiscounts::class);
    expect(bestDiscounts([$line], $customer)[0]->deal->id)->toBe($categoryDeal->id);

    Feature::deactivateForEveryone(CategoryDiscounts::class);
    expect(bestDiscounts([$line], $customer)[0])->toBeNull();
});

test('a new kind of rule plugs in through the container, and a discount never exceeds its line', function () {
    app()->tag([FlatAmountTestRule::class], 'discount-rules');
    DiscountRule::factory()->create(['type' => 'flat', 'settings' => ['amount' => '50.00']]);

    $discount = bestDiscounts([cartLine(Product::factory()->create(), '10.00', 2)])[0];

    expect((string) $discount->amount)->toBe('20.00');
});

test('the customer\'s orders are counted once per cart, and only when a loyalty deal needs them', function () {
    $lines = [
        cartLine(Product::factory()->create(), '10.00'),
        cartLine(Product::factory()->create(), '10.00'),
        cartLine(Product::factory()->create(), '10.00'),
    ];
    $customer = User::factory()->create();
    $orderQueries = function () use ($lines, $customer): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        bestDiscounts($lines, $customer);

        return collect(DB::getQueryLog())
            ->filter(fn (array $query) => str_contains($query['query'], 'from "orders"'))
            ->count();
    };

    DiscountRule::factory()->quantity(5, 10)->create();
    expect($orderQueries())->toBe(0);

    DiscountRule::factory()->loyalty(1, 5)->create();
    expect($orderQueries())->toBe(1);
});
