<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SubOrder;
use App\Models\User;
use App\Models\Vendor;

test('guests cannot see an order', function () {
    $order = Order::factory()->create();

    $this->getJson(route('api.orders.show', $order))->assertUnauthorized();
});

test('customers see their order with its sub-orders and items', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $order = Order::factory()->for($user)->create(['total' => '43.00']);
    $vendor = Vendor::factory()->create(['name' => 'UrbanByte Electronics']);
    $subOrder = SubOrder::factory()->for($order)->for($vendor)->create([
        'total' => '43.00',
        'notified_at' => '2026-12-10 09:30:00',
    ]);
    $product = Product::factory()->create([
        'name' => 'Wireless Mouse',
        'image_url' => '/storage/products/wireless-mouse.jpg',
    ]);
    $item = OrderItem::factory()->for($subOrder)->for($product)->create([
        'quantity' => 2,
        'unit_price' => '21.50',
        'line_total' => '43.00',
    ]);

    $this->getJson(route('api.orders.show', $order))
        ->assertOk()
        ->assertExactJson(['data' => [
            'id' => $order->id,
            'total' => '43.00',
            'created_at' => $order->created_at?->toIso8601String(),
            'sub_orders' => [[
                'id' => $subOrder->id,
                'vendor' => ['id' => $vendor->id, 'name' => 'UrbanByte Electronics'],
                'total' => '43.00',
                'notified_at' => '2026-12-10T09:30:00+00:00',
                'items' => [[
                    'id' => $item->id,
                    'product' => [
                        'id' => $product->id,
                        'name' => 'Wireless Mouse',
                        'image_url' => url('/storage/products/wireless-mouse.jpg'),
                    ],
                    'quantity' => 2,
                    'unit_price' => '21.50',
                    'line_total' => '43.00',
                ]],
            ]],
        ]]);
});

test("customers cannot see someone else's order", function () {
    $this->actingAs(User::factory()->create());
    $order = Order::factory()->create();

    $this->getJson(route('api.orders.show', $order))->assertForbidden();
});

test('an unknown order is not found', function () {
    $this->actingAs(User::factory()->create());

    $this->getJson(route('api.orders.show', 999))->assertNotFound();
});
