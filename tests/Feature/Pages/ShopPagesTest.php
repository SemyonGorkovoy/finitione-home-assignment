<?php

use App\Http\Requests\CartRequest;
use App\Models\Order;
use App\Models\User;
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

test('pages get the cart quantity limit the API enforces', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('shop'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('cart.maxQuantity', CartRequest::MAX_QUANTITY));
});
