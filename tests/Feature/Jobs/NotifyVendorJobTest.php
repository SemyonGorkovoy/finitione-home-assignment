<?php

use App\Jobs\NotifyVendorJob;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SubOrder;
use App\Models\Vendor;
use Illuminate\Support\Facades\Log;

test('the vendor notification is logged with the sub-order lines and total', function () {
    Log::spy();
    $vendor = Vendor::factory()->create(['name' => 'UrbanByte Electronics', 'email' => 'orders@urbanbyte.test']);
    $subOrder = SubOrder::factory()->for($vendor)->create(['total' => '92.00']);
    $mouse = Product::factory()->create(['name' => 'Wireless Mouse']);
    $keyboard = Product::factory()->create(['name' => 'Mechanical Keyboard']);
    OrderItem::factory()->for($subOrder)->for($mouse)->create(['quantity' => 2, 'unit_price' => '21.50', 'line_total' => '43.00']);
    OrderItem::factory()->for($subOrder)->for($keyboard)->create(['quantity' => 1, 'unit_price' => '49.00', 'line_total' => '49.00']);

    (new NotifyVendorJob($subOrder))->handle();

    Log::shouldHaveReceived('info')->once()->with(
        "Vendor notified: sub-order {$subOrder->id} for UrbanByte Electronics",
        [
            'vendor' => ['id' => $vendor->id, 'name' => 'UrbanByte Electronics', 'email' => 'orders@urbanbyte.test'],
            'order_id' => $subOrder->order_id,
            'sub_order_id' => $subOrder->id,
            'lines' => [
                ['product_id' => $mouse->id, 'product' => 'Wireless Mouse', 'quantity' => 2, 'unit_price' => '21.50', 'line_total' => '43.00'],
                ['product_id' => $keyboard->id, 'product' => 'Mechanical Keyboard', 'quantity' => 1, 'unit_price' => '49.00', 'line_total' => '49.00'],
            ],
            'total' => '92.00',
        ],
    );
    expect($subOrder->fresh()?->notified_at)->not->toBeNull();
});

test('a sub-order already notified is not notified again', function () {
    Log::spy();
    $subOrder = SubOrder::factory()->create(['notified_at' => '2026-12-10 09:30:00']);

    (new NotifyVendorJob($subOrder))->handle();

    Log::shouldNotHaveReceived('info');
    expect($subOrder->fresh()?->notified_at?->toDateTimeString())->toBe('2026-12-10 09:30:00');
});

test('the notification reaches the log file', function () {
    $path = storage_path('logs/notify-vendor-test.log');
    @unlink($path);
    config([
        'logging.default' => 'single',
        'logging.channels.single.path' => $path,
    ]);
    $subOrder = SubOrder::factory()->for(Vendor::factory()->state(['name' => 'HomeNest Supplies']))->create();

    (new NotifyVendorJob($subOrder))->handle();

    expect(file_get_contents($path))->toContain("Vendor notified: sub-order {$subOrder->id} for HomeNest Supplies");
    unlink($path);
});
