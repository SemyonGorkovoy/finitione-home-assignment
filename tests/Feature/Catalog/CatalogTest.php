<?php

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Vendor;
use App\Models\VendorProduct;
use Database\Seeders\CatalogSeeder;
use Illuminate\Database\QueryException;

test('a product can be offered by several vendors at different prices', function () {
    $product = Product::factory()->create();
    $vendors = Vendor::factory()->count(3)->create();

    foreach ($vendors as $i => $vendor) {
        VendorProduct::factory()->for($vendor)->for($product)->create(['price' => 10 + $i]);
    }

    expect($product->offers()->count())->toBe(3)
        ->and($product->offers()->pluck('price')->all())->toEqualCanonicalizing(['10.00', '11.00', '12.00']);
});

test('a vendor cannot list the same product twice', function () {
    $offer = VendorProduct::factory()->create();

    VendorProduct::factory()->create([
        'vendor_id' => $offer->vendor_id,
        'product_id' => $offer->product_id,
    ]);
})->throws(QueryException::class);

test('price is stored and read as a two-decimal string', function () {
    $offer = VendorProduct::factory()->create(['price' => '12.5']);

    expect($offer->fresh()?->price)->toBe('12.50');
});

test('a category that still has products cannot be deleted', function () {
    $category = ProductCategory::factory()->has(Product::factory())->create();

    $category->delete();
})->throws(QueryException::class);

test('deleting a vendor removes its offers but keeps the products', function () {
    $offer = VendorProduct::factory()->create();

    $offer->vendor->delete();

    expect(VendorProduct::count())->toBe(0)
        ->and(Product::find($offer->product_id))->not->toBeNull();
});

test('the catalog seeder creates products sold by several vendors', function () {
    $this->seed(CatalogSeeder::class);

    expect(Vendor::count())->toBe(4)
        ->and(ProductCategory::count())->toBe(4)
        ->and(Product::count())->toBe(12)
        ->and(Product::has('offers', '>=', 2)->count())->toBe(9)
        ->and(Product::doesntHave('offers')->count())->toBe(0);
});

test('running the catalog seeder twice does not duplicate rows', function () {
    $this->seed(CatalogSeeder::class);
    $this->seed(CatalogSeeder::class);

    expect(Vendor::count())->toBe(4)
        ->and(Product::count())->toBe(12)
        ->and(VendorProduct::count())->toBe(24);
});
