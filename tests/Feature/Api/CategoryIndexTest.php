<?php

use App\Models\Offer;
use App\Models\Product;
use App\Models\ProductCategory;

test('guests can list the categories with products on sale, by name, with how many', function () {
    $books = ProductCategory::factory()->create(['name' => 'Books']);
    $electronics = ProductCategory::factory()->create(['name' => 'Electronics']);
    // Two electronics products, one of them sold by two vendors, and a book.
    Product::factory()->for($electronics, 'category')->has(Offer::factory()->count(2))->create();
    Product::factory()->for($electronics, 'category')->has(Offer::factory())->create();
    Product::factory()->for($books, 'category')->has(Offer::factory())->create();

    $this->getJson(route('api.categories.index'))
        ->assertOk()
        ->assertExactJson(['data' => [
            ['id' => $books->id, 'name' => 'Books', 'products_count' => 1],
            ['id' => $electronics->id, 'name' => 'Electronics', 'products_count' => 2],
        ]]);
});

test('products without offers do not count, and a category with none on sale is hidden', function () {
    $listed = ProductCategory::factory()->create(['name' => 'Listed']);
    Offer::factory()->for(Product::factory()->for($listed, 'category'))->create();
    Product::factory()->for($listed, 'category')->create();
    Product::factory()->for(ProductCategory::factory()->state(['name' => 'Nothing on sale']), 'category')->create();
    ProductCategory::factory()->create(['name' => 'Empty']);

    $this->getJson(route('api.categories.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Listed')
        ->assertJsonPath('data.0.products_count', 1);
});
