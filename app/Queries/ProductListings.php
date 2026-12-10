<?php

namespace App\Queries;

use App\Data\ProductListing;
use App\Models\Product;
use App\Services\Pricing\LowestPriceResolver;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * One page of the shop's product list: the products that have at least one
 * offer, each with its cheapest offer. Both the JSON API and the shop page
 * use it, so they always list the same products in the same order.
 */
class ProductListings
{
    /**
     * Products per page. Small enough that the demo's catalog spans more
     * than one page.
     */
    public const int PER_PAGE = 6;

    public function __construct(private readonly LowestPriceResolver $prices) {}

    /**
     * The page named by the request's `?page=N`, of the products in the
     * given categories, or in all of them when none are given.
     *
     * Both orders are served by an index on products: (name, id) for all
     * categories, (product_category_id, name, id) for a filter.
     *
     * @param  list<int>  $categoryIds
     * @return LengthAwarePaginator<int, ProductListing>
     */
    public function page(array $categoryIds = []): LengthAwarePaginator
    {
        $products = Product::query()
            ->with('category')
            ->withCount('offers')
            ->has('offers')
            ->when($categoryIds !== [], fn ($query) => $query->whereIn('product_category_id', $categoryIds))
            // The id breaks ties between equal names, so no product shows
            // up on two pages or on none.
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(self::PER_PAGE);

        // Prices are looked up for this page's products only.
        $cheapest = $this->prices->cheapestOffers($products->getCollection()->modelKeys());

        $listings = $products->getCollection()
            // Guards against an offer deleted between the two queries.
            ->filter(fn (Product $product) => $cheapest->has($product->id))
            ->map(fn (Product $product) => new ProductListing(
                product: $product,
                cheapestOffer: $cheapest->get($product->id),
                otherVendorsCount: $product->offers_count - 1,
            ))
            ->values();

        return (new LengthAwarePaginator(
            $listings,
            $products->total(),
            $products->perPage(),
            $products->currentPage(),
            ['path' => $products->path(), 'pageName' => $products->getPageName()],
        ))
            // The page links keep the filter.
            ->withQueryString();
    }
}
