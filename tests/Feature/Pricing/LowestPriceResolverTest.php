<?php

use App\Models\Offer;
use App\Models\Product;
use App\Models\Vendor;
use App\Services\Pricing\LowestPriceResolver;
use Illuminate\Support\Facades\DB;

function offer(Product $product, Vendor $vendor, string $price): Offer
{
    return Offer::factory()->for($product)->for($vendor)->create(['price' => $price]);
}

test('the cheapest vendor wins for each product', function () {
    [$a, $b, $c] = Vendor::factory()->count(3)->create();
    $mouse = Product::factory()->create();
    $mat = Product::factory()->create();

    offer($mouse, $a, '24.99');
    offer($mouse, $b, '21.50');
    offer($mouse, $c, '23.00');
    offer($mat, $a, '18.49');
    offer($mat, $c, '22.00');

    $cheapest = app(LowestPriceResolver::class)->cheapestOffers([$mouse->id, $mat->id]);

    expect($cheapest)->toHaveCount(2)
        ->and($cheapest[$mouse->id]->vendor_id)->toBe($b->id)
        ->and($cheapest[$mouse->id]->price)->toBe('21.50')
        ->and($cheapest[$mat->id]->vendor_id)->toBe($a->id);
});

test('prices are compared as numbers, not text', function () {
    [$a, $b] = Vendor::factory()->count(2)->create();
    $product = Product::factory()->create();

    offer($product, $a, '9.99');
    offer($product, $b, '100.00');

    $cheapest = app(LowestPriceResolver::class)->cheapestOffers([$product->id]);

    expect($cheapest[$product->id]->vendor_id)->toBe($a->id);
});

test('a price tie goes to the vendor with the lowest id', function () {
    [$first, $second] = Vendor::factory()->count(2)->create();
    $product = Product::factory()->create();

    // Created in reverse order, so insertion order can't decide the tie.
    offer($product, $second, '44.90');
    offer($product, $first, '44.90');

    $cheapest = app(LowestPriceResolver::class)->cheapestOffers([$product->id]);

    expect($cheapest[$product->id]->vendor_id)->toBe($first->id);
});

test('products without offers are left out', function () {
    $withOffer = Offer::factory()->create()->product;
    $withoutOffer = Product::factory()->create();

    $cheapest = app(LowestPriceResolver::class)->cheapestOffers([$withOffer->id, $withoutOffer->id]);

    expect($cheapest->keys()->all())->toBe([$withOffer->id]);
});

test('the vendor is loaded with the offer', function () {
    $offer = Offer::factory()->create();

    $cheapest = app(LowestPriceResolver::class)->cheapestOffers([$offer->product_id]);

    expect($cheapest[$offer->product_id]->relationLoaded('vendor'))->toBeTrue();
});

test('any number of products costs two queries: offers and their vendors', function () {
    $productIds = Offer::factory()->count(5)->create()->pluck('product_id')->all();

    DB::enableQueryLog();
    app(LowestPriceResolver::class)->cheapestOffers($productIds);

    expect(DB::getQueryLog())->toHaveCount(2);
});

test('only the cheapest offer per product is loaded, not every offer', function () {
    [$a, $b, $c] = Vendor::factory()->count(3)->create();
    $product = Product::factory()->create();

    offer($product, $a, '24.99');
    offer($product, $b, '21.50');
    offer($product, $c, '23.00');

    DB::enableQueryLog();
    app(LowestPriceResolver::class)->cheapestOffers([$product->id]);

    // The vendors query asks only for the vendors of the offers that came
    // back: one, the winner's, not all three. (Eager loading writes integer
    // keys into the SQL instead of binding them.)
    expect(DB::getQueryLog()[1]['query'])->toEndWith("in ({$b->id})");
});

test('no product ids means no query and an empty result', function () {
    DB::enableQueryLog();

    $cheapest = app(LowestPriceResolver::class)->cheapestOffers([]);

    expect($cheapest)->toBeEmpty()
        ->and(DB::getQueryLog())->toBeEmpty();
});
