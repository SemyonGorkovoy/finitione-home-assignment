<?php

use App\Features\CategoryDiscounts;
use App\Models\DiscountRule;
use App\Models\Offer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Laravel\Pennant\Feature;

beforeEach(function () {
    Queue::fake();
});

/**
 * A cart of three lines over two vendors, with a category deal and a
 * quantity deal. Each line gets at most one discount:
 * - French Press (kitchen) 2 × 27.40 = 54.80, 10% off = 5.48 → 49.32
 * - Yoga Mat 5 × 18.49 = 92.45, 15% off = 13.8675 → 13.87 → 78.58
 * - Wireless Mouse 1 × 21.50, no deal applies.
 *
 * @return array{items: list<array{product_id: int, quantity: int}>, northwind: Vendor, bluecart: Vendor, kitchenDeal: DiscountRule, bulkDeal: DiscountRule}
 */
function discountedCart(): array
{
    $kitchen = ProductCategory::factory()->create(['name' => 'Home & Kitchen']);
    $kitchenDeal = DiscountRule::factory()->category($kitchen, 10)->create();
    $bulkDeal = DiscountRule::factory()->quantity(5, 15)->create();

    $northwind = Vendor::factory()->create(['name' => 'Northwind Supply']);
    $bluecart = Vendor::factory()->create(['name' => 'BlueCart Wholesale']);

    $press = Product::factory()->for($kitchen, 'category')->create(['name' => 'French Press']);
    $mat = Product::factory()->create(['name' => 'Yoga Mat']);
    $mouse = Product::factory()->create(['name' => 'Wireless Mouse']);
    Offer::factory()->for($press)->for($northwind)->create(['price' => '27.40']);
    Offer::factory()->for($mat)->for($bluecart)->create(['price' => '18.49']);
    Offer::factory()->for($mouse)->for($northwind)->create(['price' => '21.50']);

    return [
        'items' => [
            ['product_id' => $press->id, 'quantity' => 2],
            ['product_id' => $mat->id, 'quantity' => 5],
            ['product_id' => $mouse->id, 'quantity' => 1],
        ],
        'northwind' => $northwind,
        'bluecart' => $bluecart,
        'kitchenDeal' => $kitchenDeal,
        'bulkDeal' => $bulkDeal,
    ];
}

test('the quote shows each line\'s best discount and the discounted totals', function () {
    $this->actingAs(User::factory()->create());
    $cart = discountedCart();

    $this->postJson(route('api.cart.quote'), ['items' => $cart['items']])
        ->assertOk()
        ->assertJsonPath('data.lines.*.subtotal', ['54.80', '92.45', '21.50'])
        ->assertJsonPath('data.lines.*.discount', [
            ['name' => '10% off Home & Kitchen', 'amount' => '5.48'],
            ['name' => 'Buy 5 or more, save 15%', 'amount' => '13.87'],
            null,
        ])
        ->assertJsonPath('data.lines.*.line_total', ['49.32', '78.58', '21.50'])
        ->assertJsonPath('data.vendors.*.vendor.id', [$cart['northwind']->id, $cart['bluecart']->id])
        ->assertJsonPath('data.vendors.*.subtotal', ['76.30', '92.45'])
        ->assertJsonPath('data.vendors.*.discount_total', ['5.48', '13.87'])
        ->assertJsonPath('data.vendors.*.total', ['70.82', '78.58'])
        ->assertJsonPath('data.subtotal', '168.75')
        ->assertJsonPath('data.discount_total', '19.35')
        ->assertJsonPath('data.total', '149.40');
});

test('checkout charges and stores the same discounts as the quote', function () {
    $this->actingAs(User::factory()->create());
    $cart = discountedCart();

    $quoted = $this->postJson(route('api.cart.quote'), ['items' => $cart['items']])->json('data.total');

    $this->postJson(route('api.checkout'), ['items' => $cart['items']])
        ->assertCreated()
        ->assertJsonPath('data.total', $quoted)
        ->assertJsonPath('data.subtotal', '168.75')
        ->assertJsonPath('data.discount_total', '19.35')
        ->assertJsonPath('data.sub_orders.*.discount_total', ['5.48', '13.87'])
        ->assertJsonPath('data.sub_orders.*.total', ['70.82', '78.58'])
        ->assertJsonPath('data.sub_orders.0.items.*.discount', [
            ['name' => '10% off Home & Kitchen', 'amount' => '5.48'],
            null,
        ]);

    $order = Order::sole();
    expect($order->total)->toBe('149.40')
        ->and($order->discount_total)->toBe('19.35');

    $items = OrderItem::query()->orderBy('id')->get();
    expect($items->pluck('discount_rule_id')->all())->toBe([$cart['kitchenDeal']->id, null, $cart['bulkDeal']->id])
        ->and($items->pluck('discount_amount')->all())->toBe(['5.48', '0.00', '13.87'])
        ->and($items->pluck('line_total')->all())->toBe(['49.32', '21.50', '78.58']);
});

test('the loyalty discount starts with the customer\'s fourth order', function () {
    $customer = User::factory()->create();
    $this->actingAs($customer);
    DiscountRule::factory()->loyalty(3, 5)->create();
    $items = [['product_id' => Offer::factory()->create(['price' => '20.00'])->product_id, 'quantity' => 1]];

    foreach (range(1, 3) as $order) {
        $this->postJson(route('api.checkout'), ['items' => $items])
            ->assertCreated()
            ->assertJsonPath('data.discount_total', null);
    }

    $this->postJson(route('api.checkout'), ['items' => $items])
        ->assertCreated()
        ->assertJsonPath('data.discount_total', '1.00')
        ->assertJsonPath('data.total', '19.00');
});

test('a rule switched off by default gives new customers no discount', function () {
    config()->set('discounts.flags.category', false);
    $this->actingAs(User::factory()->create());
    $cart = discountedCart();

    $this->postJson(route('api.cart.quote'), ['items' => $cart['items']])
        ->assertOk()
        ->assertJsonPath('data.lines.0.discount', null)
        ->assertJsonPath('data.lines.1.discount.name', 'Buy 5 or more, save 15%');
});

test('a rule switched off for everyone also reaches customers seen before', function () {
    $customer = User::factory()->create();
    $this->actingAs($customer);
    $cart = discountedCart();

    $this->postJson(route('api.cart.quote'), ['items' => $cart['items']])
        ->assertJsonPath('data.lines.0.discount.name', '10% off Home & Kitchen');

    Feature::deactivateForEveryone(CategoryDiscounts::class);

    $this->postJson(route('api.cart.quote'), ['items' => $cart['items']])
        ->assertJsonPath('data.lines.0.discount', null);
});

test('past orders keep their discount when the deal is deleted', function () {
    $this->actingAs(User::factory()->create());
    $cart = discountedCart();

    $orderId = $this->postJson(route('api.checkout'), ['items' => $cart['items']])->json('data.id');
    $cart['kitchenDeal']->delete();

    expect(OrderItem::query()->whereNotNull('discount_rule_id')->count())->toBe(1);

    $this->getJson(route('api.orders.show', $orderId))
        ->assertOk()
        ->assertJsonPath('data.sub_orders.0.items.0.discount', ['name' => '10% off Home & Kitchen', 'amount' => '5.48'])
        ->assertJsonPath('data.total', '149.40');
});

test('pricing a cart takes the same number of queries whatever its size', function () {
    $customer = User::factory()->create();
    $this->actingAs($customer);
    $kitchen = ProductCategory::factory()->create();
    DiscountRule::factory()->category($kitchen, 10)->create();
    DiscountRule::factory()->quantity(5, 15)->create();
    DiscountRule::factory()->loyalty(1, 5)->create();
    Order::factory()->for($customer)->create();

    $items = Product::factory()
        ->count(40)
        ->for($kitchen, 'category')
        ->has(Offer::factory()->count(2))
        ->create()
        ->map(fn (Product $product) => ['product_id' => $product->id, 'quantity' => 5])
        ->all();

    $queriesFor = function (array $items): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->postJson(route('api.cart.quote'), ['items' => $items])->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    // The first quote stores the customer's feature flags; later ones read them.
    $queriesFor(array_slice($items, 0, 1));

    expect($queriesFor($items))->toBe($queriesFor(array_slice($items, 0, 2)));
});

test('guests get the deals that don\'t depend on who they are', function () {
    $cart = discountedCart();
    DiscountRule::factory()->loyalty(1, 50)->create();

    // As a logged-in customer with an earlier order, loyalty's 50% would win
    // every line. A guest has no orders, so only category and quantity apply.
    $this->postJson(route('api.cart.quote'), ['items' => $cart['items']])
        ->assertOk()
        ->assertJsonPath('data.lines.*.discount.name', ['10% off Home & Kitchen', 'Buy 5 or more, save 15%', null])
        ->assertJsonPath('data.total', '149.40');
});

test('guests cannot place an order, even with a priced cart', function () {
    $cart = discountedCart();

    $this->postJson(route('api.cart.quote'), ['items' => $cart['items']])->assertOk();
    $this->postJson(route('api.checkout'), ['items' => $cart['items']])->assertUnauthorized();

    expect(Order::count())->toBe(0);
});
