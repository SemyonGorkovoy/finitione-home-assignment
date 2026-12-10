<?php

namespace App\Http\Controllers\Api;

use App\Data\ProductListing;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductListingResource;
use App\Models\Product;
use App\Services\Pricing\LowestPriceResolver;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    /**
     * Every product that has at least one offer, with its cheapest offer.
     */
    public function index(LowestPriceResolver $prices): AnonymousResourceCollection
    {
        $products = Product::query()
            ->with('category')
            ->withCount('offers')
            ->has('offers')
            ->orderBy('name')
            ->get();

        $cheapest = $prices->cheapestOffers($products->modelKeys());

        $listings = $products
            // Guards against an offer deleted between the two queries.
            ->filter(fn (Product $product) => $cheapest->has($product->id))
            ->map(fn (Product $product) => new ProductListing(
                product: $product,
                cheapestOffer: $cheapest->get($product->id),
                otherVendorsCount: $product->offers_count - 1,
            ))
            ->values();

        return ProductListingResource::collection($listings);
    }
}
