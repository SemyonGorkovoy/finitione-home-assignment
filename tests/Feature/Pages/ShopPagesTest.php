<?php

use App\Http\Requests\CartRequest;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Queries\ProductListings;
use Inertia\Testing\AssertableInertia as Assert;

test('the site root opens the shop', function () {
    $this->get('/')->assertRedirect('/shop');
});

test('guests can browse, fill a cart and review it', function (string $route, string $component) {
    $this->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('auth.user', null));
})->with([
    ['shop', 'shop'],
    ['cart', 'cart'],
    ['checkout', 'checkout'],
]);

test('guests are sent to the login page from an order', function () {
    $order = Order::factory()->create();

    $this->get(route('orders.show', $order))->assertRedirect(route('login'));
});

test('customers see the shop pages', function (string $route, string $component) {
    $this->actingAs(User::factory()->create());

    $this->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    ['shop', 'shop'],
    ['cart', 'cart'],
    ['checkout', 'checkout'],
]);

test('customers see their order page, which gets the order id', function () {
    $user = User::factory()->create();
    $order = Order::factory()->for($user)->create();
    $this->actingAs($user);

    $this->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('orders/show')
            ->where('orderId', $order->id));
});

test("customers cannot open someone else's order page", function () {
    $this->actingAs(User::factory()->create());
    $order = Order::factory()->create();

    $this->get(route('orders.show', $order))->assertForbidden();
});

test('logging in lands on the shop', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('shop', absolute: false));
});

test('the shop gets the first page of products as an infinite-scroll prop', function () {
    foreach (range(1, ProductListings::PER_PAGE * 2 + 1) as $i) {
        Offer::factory()->for(Product::factory()->state(['name' => sprintf('Product %02d', $i)]))->create();
    }

    $response = $this->get(route('shop'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('shop')
            ->has('products.data', ProductListings::PER_PAGE)
            ->where('products.data.0.name', 'Product 01')
            ->where('products.meta.total', ProductListings::PER_PAGE * 2 + 1));

    expect($response->viewData('page')['scrollProps']['products'])->toMatchArray([
        'pageName' => 'page',
        'previousPage' => null,
        'currentPage' => 1,
        'nextPage' => 2,
    ]);
});

test('opening the shop on a later page renders that page, with both neighbours to load', function () {
    foreach (range(1, ProductListings::PER_PAGE * 2 + 1) as $i) {
        Offer::factory()->for(Product::factory()->state(['name' => sprintf('Product %02d', $i)]))->create();
    }

    $response = $this->get(route('shop', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', ProductListings::PER_PAGE)
            ->where('products.data.0.name', sprintf('Product %02d', ProductListings::PER_PAGE + 1)));

    expect($response->viewData('page')['scrollProps']['products'])->toMatchArray([
        'previousPage' => 1,
        'currentPage' => 2,
        'nextPage' => 3,
    ]);
});

test('the next page is merged into the list, not swapped for it', function () {
    foreach (range(1, ProductListings::PER_PAGE + 1) as $i) {
        Offer::factory()->for(Product::factory()->state(['name' => sprintf('Product %02d', $i)]))->create();
    }

    $version = $this->get(route('shop'))->viewData('page')['version'];

    // What <InfiniteScroll> sends when the end of the list scrolls into view.
    $page = $this->get(route('shop', ['page' => 2]), [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) $version,
        'X-Inertia-Partial-Component' => 'shop',
        'X-Inertia-Partial-Data' => 'products',
        'X-Inertia-Infinite-Scroll-Merge-Intent' => 'append',
    ])->assertOk()->json();

    expect($page['props']['products']['data'])->toHaveCount(1)
        ->and($page['mergeProps'])->toContain('products.data')
        ->and($page['scrollProps']['products']['nextPage'])->toBeNull();
});

test('the shop can be opened filtered to some categories', function () {
    [$books, $kitchen] = ProductCategory::factory()->count(2)->create();
    Offer::factory()->for(Product::factory()->for($books, 'category')->state(['name' => 'Clean Code']))->create();
    Offer::factory()->for(Product::factory()->for($kitchen, 'category')->state(['name' => 'French Press']))->create();

    $this->get(route('shop', ['categories' => [$kitchen->id]]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.name', 'French Press'));
});

test('changing the filter replaces the list instead of appending to it', function () {
    [$books, $kitchen] = ProductCategory::factory()->count(2)->create();
    Offer::factory()->for(Product::factory()->for($books, 'category'))->create();
    Offer::factory()->for(Product::factory()->for($kitchen, 'category')->state(['name' => 'French Press']))->create();

    $version = $this->get(route('shop'))->viewData('page')['version'];

    // What the category badges send: a visit that reloads only the products
    // and resets their infinite-scroll state.
    $page = $this->get(route('shop', ['categories' => [$kitchen->id]]), [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) $version,
        'X-Inertia-Partial-Component' => 'shop',
        'X-Inertia-Partial-Data' => 'products',
        'X-Inertia-Reset' => 'products',
    ])->assertOk()->json();

    expect($page['props']['products']['data'])->toHaveCount(1)
        ->and($page['props']['products']['data'][0]['name'])->toBe('French Press')
        ->and($page['mergeProps'] ?? [])->not->toContain('products.data')
        ->and($page['scrollProps']['products']['reset'])->toBeTrue();
});

test('pages get the cart quantity limit the API enforces', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('shop'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('cart.maxQuantity', CartRequest::MAX_QUANTITY));
});
