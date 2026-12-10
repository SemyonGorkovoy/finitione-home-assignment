<?php

namespace App\Services\Pricing;

use App\Models\VendorProduct;
use Illuminate\Support\Collection;

/**
 * Picks the cheapest vendor offer for each product.
 *
 * This is the single place that decides which vendor sells a product:
 * the product list, the cart quote and checkout all go through it.
 */
class LowestPriceResolver
{
    /**
     * The cheapest offer per product, with its vendor loaded.
     *
     * The lowest price wins. On a tie the lowest vendor id wins, so the
     * result is the same every time. Products without any offer are absent
     * from the result. All offers are loaded in one query, whatever the
     * number of products.
     *
     * @param  array<int, int>  $productIds
     * @return Collection<int, VendorProduct> Keyed by product id.
     */
    public function cheapestOffers(array $productIds): Collection
    {
        if ($productIds === []) {
            return new Collection;
        }

        return VendorProduct::query()
            ->with('vendor')
            ->whereIn('product_id', $productIds)
            ->orderBy('price')
            ->orderBy('vendor_id')
            ->get()
            // Sorted by price, so the first offer seen for a product is its cheapest.
            ->unique('product_id')
            ->keyBy('product_id')
            ->toBase();
    }
}
