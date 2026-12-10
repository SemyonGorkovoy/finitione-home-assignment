<?php

use App\Http\Requests\ProductFilterRequest;
use App\Models\Offer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Models\Vendor;
use App\Queries\ProductListings;
use App\Services\Pricing\LowestPriceResolver;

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
        'image_url' => '/images/products/wireless-mouse.jpg',
    ]);
    $cheap = Vendor::factory()->create(['name' => 'UrbanByte Electronics']);
    Offer::factory()->for($product)->for(Vendor::factory())->create(['price' => '24.99']);
    Offer::factory()->for($product)->for($cheap)->create(['price' => '21.50']);
    Offer::factory()->for($product)->for(Vendor::factory())->create(['price' => '23.00']);

    $this->getJson(route('api.products.index'))
        ->assertOk()
        ->assertJsonPath('data', [[
            'id' => $product->id,
            'name' => 'Wireless Mouse',
            'description' => $product->description,
            'image_url' => url('/images/products/wireless-mouse.jpg'),
            'category' => ['id' => $category->id, 'name' => 'Electronics'],
            'cheapest_offer' => [
                'vendor' => ['id' => $cheap->id, 'name' => 'UrbanByte Electronics'],
                'price' => '21.50',
            ],
            'other_vendors_count' => 2,
        ]]);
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

test('products come in pages with pagination meta', function () {
    $perPage = ProductListings::PER_PAGE;
    foreach (range(1, $perPage + 2) as $i) {
        Offer::factory()->for(Product::factory()->state(['name' => sprintf('Product %02d', $i)]))->create();
    }

    $this->getJson(route('api.products.index'))
        ->assertOk()
        ->assertJsonCount($perPage, 'data')
        ->assertJsonPath('data.0.name', 'Product 01')
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('meta.per_page', $perPage)
        ->assertJsonPath('meta.total', $perPage + 2);

    $this->getJson(route('api.products.index', ['page' => 2]))
        ->assertOk()
        ->assertJsonPath('data.*.name', [
            sprintf('Product %02d', $perPage + 1),
            sprintf('Product %02d', $perPage + 2),
        ])
        ->assertJsonPath('meta.current_page', 2);
});

test('products with the same name keep a stable order across pages', function () {
    $perPage = ProductListings::PER_PAGE;
    $ids = collect(range(1, $perPage + 1))
        ->map(fn () => Offer::factory()->for(Product::factory()->state(['name' => 'Same Name']))->create()->product_id);

    $first = $this->getJson(route('api.products.index'))->json('data.*.id');
    $second = $this->getJson(route('api.products.index', ['page' => 2]))->json('data.*.id');

    expect([...$first, ...$second])->toBe($ids->sort()->values()->all());
});

test('a page past the last one is empty', function () {
    Offer::factory()->create();

    $this->getJson(route('api.products.index', ['page' => 5]))
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('meta.last_page', 1);
});

test('only the products on the page are priced', function () {
    foreach (range(1, ProductListings::PER_PAGE * 3) as $i) {
        Offer::factory()->for(Product::factory()->state(['name' => sprintf('Product %02d', $i)]))->create();
    }

    $this->partialMock(LowestPriceResolver::class)
        ->shouldReceive('cheapestOffers')
        ->once()
        ->withArgs(fn (array $productIds) => count($productIds) === ProductListings::PER_PAGE)
        ->passthru();

    $this->getJson(route('api.products.index'))
        ->assertOk()
        ->assertJsonCount(ProductListings::PER_PAGE, 'data');
});

test('products can be filtered to one or more categories', function () {
    [$books, $kitchen, $sports] = ProductCategory::factory()->count(3)->create();
    foreach ([[$books, 'Clean Code'], [$kitchen, 'French Press'], [$sports, 'Yoga Mat'], [$books, 'Refactoring']] as [$category, $name]) {
        Offer::factory()->for(Product::factory()->for($category, 'category')->state(['name' => $name]))->create();
    }

    $this->getJson(route('api.products.index', ['categories' => [$books->id]]))
        ->assertOk()
        ->assertJsonPath('data.*.name', ['Clean Code', 'Refactoring'])
        ->assertJsonPath('meta.total', 2);

    $this->getJson(route('api.products.index', ['categories' => [$books->id, $sports->id]]))
        ->assertOk()
        ->assertJsonPath('data.*.name', ['Clean Code', 'Refactoring', 'Yoga Mat']);
});

test('the page links keep the category filter', function () {
    $category = ProductCategory::factory()->create();
    Product::factory()->count(ProductListings::PER_PAGE + 1)
        ->for($category, 'category')
        ->has(Offer::factory())
        ->create();

    $next = $this->getJson(route('api.products.index', ['categories' => [$category->id]]))
        ->assertOk()
        ->json('links.next');

    expect(urldecode($next))->toContain("categories[0]={$category->id}")
        ->toContain('page=2');
});

test('an unknown category matches no products', function () {
    Offer::factory()->create();

    $this->getJson(route('api.products.index', ['categories' => [999]]))
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

test('a malformed category filter is rejected', function (array $query) {
    $this->getJson(route('api.products.index', $query))
        ->assertUnprocessable();
})->with([
    'not a list' => [['categories' => 'books']],
    'not a number' => [['categories' => ['books']]],
    'zero' => [['categories' => [0]]],
    'repeated' => [['categories' => [1, 1]]],
    'too many' => [['categories' => range(1, ProductFilterRequest::MAX_CATEGORIES + 1)]],
]);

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
