<?php

use App\Models\Offer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Models\Vendor;

test('guests can list products', function () {
    Offer::factory()->create();

    $this->getJson(route('api.products.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

test('each product is listed with its cheapest offer and how many other vendors sell it', function () {
    $this->actingAs(User::factory()->create());

    $category = ProductCategory::factory()->create(['name' => 'Electronics']);
    $product = Product::factory()->for($category, 'category')->create([
        'name' => 'Wireless Mouse',
        'image_url' => '/storage/products/wireless-mouse.jpg',
    ]);
    $cheap = Vendor::factory()->create(['name' => 'UrbanByte Electronics']);
    Offer::factory()->for($product)->for(Vendor::factory())->create(['price' => '24.99']);
    Offer::factory()->for($product)->for($cheap)->create(['price' => '21.50']);
    Offer::factory()->for($product)->for(Vendor::factory())->create(['price' => '23.00']);

    $this->getJson(route('api.products.index'))
        ->assertOk()
        ->assertExactJson(['data' => [[
            'id' => $product->id,
            'name' => 'Wireless Mouse',
            'description' => $product->description,
            'image_url' => url('/storage/products/wireless-mouse.jpg'),
            'category' => ['id' => $category->id, 'name' => 'Electronics'],
            'cheapest_offer' => [
                'vendor' => ['id' => $cheap->id, 'name' => 'UrbanByte Electronics'],
                'price' => '21.50',
            ],
            'other_vendors_count' => 2,
        ]]]);
});

test('a product sold by one vendor has no other vendors', function () {
    $this->actingAs(User::factory()->create());
    Offer::factory()->create();

    $this->getJson(route('api.products.index'))
        ->assertOk()
        ->assertJsonPath('data.0.other_vendors_count', 0);
});

test('products without offers are hidden', function () {
    $this->actingAs(User::factory()->create());
    $listed = Offer::factory()->create()->product;
    Product::factory()->create();

    $this->getJson(route('api.products.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $listed->id);
});

test('products are sorted by name and a missing image is null', function () {
    $this->actingAs(User::factory()->create());
    foreach (['Yoga Mat', 'Clean Code', 'French Press'] as $name) {
        Offer::factory()->for(Product::factory()->state(['name' => $name]))->create();
    }

    $this->getJson(route('api.products.index'))
        ->assertOk()
        ->assertJsonPath('data.*.name', ['Clean Code', 'French Press', 'Yoga Mat'])
        ->assertJsonPath('data.0.image_url', null);
});
