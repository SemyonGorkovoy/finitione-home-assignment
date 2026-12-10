<?php

use App\Actions\Orders\PlaceOrder;
use App\Jobs\NotifyVendorJob;
use App\Models\Offer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SubOrder;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;

test('guests cannot check out', function () {
    $product = Offer::factory()->create()->product;

    $this->postJson(route('api.checkout'), [
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
    ])->assertUnauthorized();

    expect(Order::count())->toBe(0);
});

test('the order is split into one sub-order per cheapest vendor', function () {
    Queue::fake();
    $user = User::factory()->create();
    $this->actingAs($user);

    $urbanByte = Vendor::factory()->create(['name' => 'UrbanByte Electronics']);
    $homeNest = Vendor::factory()->create(['name' => 'HomeNest Supplies']);

    $mouse = Product::factory()->create();
    Offer::factory()->for($mouse)->for($urbanByte)->create(['price' => '21.50']);
    Offer::factory()->for($mouse)->for($homeNest)->create(['price' => '24.99']);

    $press = Product::factory()->create();
    Offer::factory()->for($press)->for($urbanByte)->create(['price' => '35.00']);
    Offer::factory()->for($press)->for($homeNest)->create(['price' => '29.95']);

    $keyboard = Product::factory()->create();
    Offer::factory()->for($keyboard)->for($urbanByte)->create(['price' => '49.00']);

    $this->postJson(route('api.checkout'), [
        'items' => [
            ['product_id' => $mouse->id, 'quantity' => 2],
            ['product_id' => $press->id, 'quantity' => 3],
            ['product_id' => $keyboard->id, 'quantity' => 1],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.total', '181.85')
        ->assertJsonPath('data.sub_orders.*.vendor.name', ['UrbanByte Electronics', 'HomeNest Supplies'])
        // UrbanByte: mouse 2 × 21.50 + keyboard 1 × 49.00.
        ->assertJsonPath('data.sub_orders.0.total', '92.00')
        ->assertJsonPath('data.sub_orders.0.items.*.product.id', [$mouse->id, $keyboard->id])
        ->assertJsonPath('data.sub_orders.0.items.*.line_total', ['43.00', '49.00'])
        // HomeNest: press 3 × 29.95.
        ->assertJsonPath('data.sub_orders.1.total', '89.85')
        ->assertJsonPath('data.sub_orders.1.items.0.product.id', $press->id)
        ->assertJsonPath('data.sub_orders.1.items.0.quantity', 3)
        ->assertJsonPath('data.sub_orders.1.items.0.unit_price', '29.95');

    $order = Order::sole();
    expect($order->user_id)->toBe($user->id)
        ->and($order->total)->toBe('181.85')
        ->and($order->subOrders()->pluck('vendor_id')->all())->toBe([$urbanByte->id, $homeNest->id])
        ->and(OrderItem::count())->toBe(3);
});

test('order items keep the price paid when the offer changes later', function () {
    Queue::fake();
    $this->actingAs(User::factory()->create());
    $offer = Offer::factory()->create(['price' => '10.00']);

    $orderId = $this->postJson(route('api.checkout'), [
        'items' => [['product_id' => $offer->product_id, 'quantity' => 2]],
    ])->assertCreated()->json('data.id');

    $offer->update(['price' => '15.00']);

    $this->getJson(route('api.orders.show', $orderId))
        ->assertOk()
        ->assertJsonPath('data.total', '20.00')
        ->assertJsonPath('data.sub_orders.0.items.0.unit_price', '10.00')
        ->assertJsonPath('data.sub_orders.0.items.0.line_total', '20.00');
});

test('one notification job is queued per vendor sub-order', function () {
    Queue::fake();
    $this->actingAs(User::factory()->create());
    [$a, $b] = Vendor::factory()->count(2)->create();
    $items = collect([$a, $a, $b])->map(fn (Vendor $vendor) => [
        'product_id' => Offer::factory()->for($vendor)->create()->product_id,
        'quantity' => 1,
    ])->all();

    $this->postJson(route('api.checkout'), ['items' => $items])->assertCreated();

    $subOrderIds = SubOrder::query()->pluck('id')->all();
    expect($subOrderIds)->toHaveCount(2);
    Queue::assertPushed(NotifyVendorJob::class, 2);
    foreach ($subOrderIds as $id) {
        Queue::assertPushed(NotifyVendorJob::class, fn (NotifyVendorJob $job) => $job->subOrder->id === $id);
    }
});

test('vendors are notified once the order is placed', function () {
    Log::spy();
    $this->actingAs(User::factory()->create());
    [$a, $b] = Vendor::factory()->count(2)->create();
    $items = collect([$a, $b])->map(fn (Vendor $vendor) => [
        'product_id' => Offer::factory()->for($vendor)->create()->product_id,
        'quantity' => 1,
    ])->all();

    // The test queue is sync, so the jobs run as soon as the order commits.
    $this->postJson(route('api.checkout'), ['items' => $items])->assertCreated();

    expect(SubOrder::query()->whereNull('notified_at')->count())->toBe(0);
    Log::shouldHaveReceived('info')->twice();
});

test('a product no vendor sells stops the checkout and saves nothing', function () {
    Queue::fake();
    $this->actingAs(User::factory()->create());
    $sold = Offer::factory()->create()->product;
    $unsold = Product::factory()->create(['name' => 'Yoga Mat']);

    $this->postJson(route('api.checkout'), [
        'items' => [
            ['product_id' => $sold->id, 'quantity' => 1],
            ['product_id' => $unsold->id, 'quantity' => 1],
        ],
    ])
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors(['items.1.product_id'])
        ->assertJsonValidationErrors(['items.1.product_id' => 'Yoga Mat is no longer sold by any vendor.']);

    expect(Order::count())->toBe(0);
    Queue::assertNothingPushed();
});

test('an empty cart is rejected', function () {
    $this->actingAs(User::factory()->create());

    $this->postJson(route('api.checkout'), ['items' => []])
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors(['items']);
});

test('a rolled-back order notifies no vendor', function () {
    Log::spy();
    $user = User::factory()->create();
    $offer = Offer::factory()->create();

    try {
        DB::transaction(function () use ($user, $offer) {
            app(PlaceOrder::class)->handle($user, [['product_id' => $offer->product_id, 'quantity' => 1]]);

            throw new RuntimeException('Simulated failure after the order was written.');
        });
    } catch (RuntimeException) {
        // Expected: the transaction rolls back.
    }

    expect(Order::count())->toBe(0);
    Log::shouldNotHaveReceived('info');
});
