<?php

use App\Models\Offer;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;

function soldProductId(): int
{
    return Offer::factory()->create()->product_id;
}

test('guests can get a cart quote', function () {
    $product = Offer::factory()->create(['price' => '12.50'])->product;

    $this->postJson(route('api.cart.quote'), [
        'items' => [['product_id' => $product->id, 'quantity' => 2]],
    ])
        ->assertOk()
        ->assertJsonPath('data.total', '25.00');
});

test('each line is priced at its cheapest vendor and the total adds up', function () {
    $this->actingAs(User::factory()->create());

    $urbanByte = Vendor::factory()->create(['name' => 'UrbanByte Electronics']);
    $homeNest = Vendor::factory()->create(['name' => 'HomeNest Supplies']);

    $mouse = Product::factory()->create([
        'name' => 'Wireless Mouse',
        'image_url' => '/storage/products/wireless-mouse.jpg',
    ]);
    Offer::factory()->for($mouse)->for($urbanByte)->create(['price' => '21.50']);
    Offer::factory()->for($mouse)->for($homeNest)->create(['price' => '24.99']);

    $press = Product::factory()->create(['name' => 'French Press', 'image_url' => null]);
    Offer::factory()->for($press)->for($urbanByte)->create(['price' => '35.00']);
    Offer::factory()->for($press)->for($homeNest)->create(['price' => '29.95']);

    $this->postJson(route('api.cart.quote'), [
        'items' => [
            ['product_id' => $mouse->id, 'quantity' => 2],
            ['product_id' => $press->id, 'quantity' => 3],
        ],
    ])
        ->assertOk()
        ->assertExactJson(['data' => [
            'lines' => [
                [
                    'product' => [
                        'id' => $mouse->id,
                        'name' => 'Wireless Mouse',
                        'image_url' => url('/storage/products/wireless-mouse.jpg'),
                    ],
                    'vendor' => ['id' => $urbanByte->id, 'name' => 'UrbanByte Electronics'],
                    'quantity' => 2,
                    'unit_price' => '21.50',
                    'subtotal' => '43.00',
                    'discount' => null,
                    'line_total' => '43.00',
                ],
                [
                    'product' => ['id' => $press->id, 'name' => 'French Press', 'image_url' => null],
                    'vendor' => ['id' => $homeNest->id, 'name' => 'HomeNest Supplies'],
                    'quantity' => 3,
                    'unit_price' => '29.95',
                    'subtotal' => '89.85',
                    'discount' => null,
                    'line_total' => '89.85',
                ],
            ],
            'vendors' => [
                [
                    'vendor' => ['id' => $urbanByte->id, 'name' => 'UrbanByte Electronics'],
                    'subtotal' => '43.00',
                    'discount_total' => null,
                    'total' => '43.00',
                ],
                [
                    'vendor' => ['id' => $homeNest->id, 'name' => 'HomeNest Supplies'],
                    'subtotal' => '89.85',
                    'discount_total' => null,
                    'total' => '89.85',
                ],
            ],
            'subtotal' => '132.85',
            'discount_total' => null,
            'total' => '132.85',
        ]]);
});

test('vendors are listed once each, in cart order, with their totals', function () {
    $this->actingAs(User::factory()->create());

    $homeNest = Vendor::factory()->create(['name' => 'HomeNest Supplies']);
    $urbanByte = Vendor::factory()->create(['name' => 'UrbanByte Electronics']);
    $mug = Offer::factory()->for($urbanByte)->create(['price' => '8.00'])->product;
    $lamp = Offer::factory()->for($homeNest)->create(['price' => '40.00'])->product;
    $cable = Offer::factory()->for($urbanByte)->create(['price' => '4.99'])->product;

    $this->postJson(route('api.cart.quote'), [
        'items' => [
            ['product_id' => $mug->id, 'quantity' => 2],
            ['product_id' => $lamp->id, 'quantity' => 1],
            ['product_id' => $cable->id, 'quantity' => 3],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.vendors.*.vendor.id', [$urbanByte->id, $homeNest->id])
        ->assertJsonPath('data.vendors.*.total', ['30.97', '40.00'])
        ->assertJsonPath('data.total', '70.97');
});

test('lines keep the order of the cart', function () {
    $this->actingAs(User::factory()->create());
    [$first, $second, $third] = Offer::factory()->count(3)->create()->pluck('product_id');

    $this->postJson(route('api.cart.quote'), [
        'items' => [
            ['product_id' => $third, 'quantity' => 1],
            ['product_id' => $first, 'quantity' => 1],
            ['product_id' => $second, 'quantity' => 1],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.lines.*.product.id', [$third, $first, $second]);
});

test('cent amounts add up exactly', function () {
    $this->actingAs(User::factory()->create());
    $dime = Offer::factory()->create(['price' => '0.10'])->product;
    $fifth = Offer::factory()->create(['price' => '0.20'])->product;

    // As floats, 0.10 * 3 + 0.20 is 0.5000000000000001.
    $this->postJson(route('api.cart.quote'), [
        'items' => [
            ['product_id' => $dime->id, 'quantity' => 3],
            ['product_id' => $fifth->id, 'quantity' => 1],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.lines.0.line_total', '0.30')
        ->assertJsonPath('data.total', '0.50');
});

test('a product no vendor sells is rejected by name', function () {
    $this->actingAs(User::factory()->create());
    $sold = Offer::factory()->create()->product;
    $unsold = Product::factory()->create(['name' => 'Yoga Mat']);

    $this->postJson(route('api.cart.quote'), [
        'items' => [
            ['product_id' => $sold->id, 'quantity' => 1],
            ['product_id' => $unsold->id, 'quantity' => 1],
        ],
    ])
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors(['items.1.product_id'])
        ->assertJsonValidationErrors(['items.1.product_id' => 'Yoga Mat is no longer sold by any vendor.']);
});

test('an unknown product is rejected', function () {
    $this->actingAs(User::factory()->create());

    $this->postJson(route('api.cart.quote'), [
        'items' => [['product_id' => 999, 'quantity' => 1]],
    ])
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors(['items.0.product_id'])
        ->assertJsonValidationErrors(['items.0.product_id' => 'This product is no longer available.']);
});

test('an invalid cart is rejected', function (array $body, string $error) {
    $this->actingAs(User::factory()->create());

    $this->postJson(route('api.cart.quote'), $body)
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors([$error]);
})->with([
    'no items key' => [fn () => [], 'items'],
    'empty cart' => [fn () => ['items' => []], 'items'],
    'items is not a list' => [fn () => ['items' => ['a' => ['product_id' => soldProductId(), 'quantity' => 1]]], 'items'],
    'missing quantity' => [fn () => ['items' => [['product_id' => soldProductId()]]], 'items.0.quantity'],
    'quantity of zero' => [fn () => ['items' => [['product_id' => soldProductId(), 'quantity' => 0]]], 'items.0.quantity'],
    'fractional quantity' => [fn () => ['items' => [['product_id' => soldProductId(), 'quantity' => 1.5]]], 'items.0.quantity'],
    'quantity over the limit' => [fn () => ['items' => [['product_id' => soldProductId(), 'quantity' => 100]]], 'items.0.quantity'],
    'missing product id' => [fn () => ['items' => [['quantity' => 1]]], 'items.0.product_id'],
    'product id is not a number' => [fn () => ['items' => [['product_id' => 'abc', 'quantity' => 1]]], 'items.0.product_id'],
]);

test('the same product twice is rejected', function () {
    $this->actingAs(User::factory()->create());
    $product = Offer::factory()->create()->product;

    $this->postJson(route('api.cart.quote'), [
        'items' => [
            ['product_id' => $product->id, 'quantity' => 1],
            ['product_id' => $product->id, 'quantity' => 2],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['items.0.product_id', 'items.1.product_id']);
});
