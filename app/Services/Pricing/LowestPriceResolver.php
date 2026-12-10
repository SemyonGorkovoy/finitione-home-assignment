<?php

namespace App\Services\Pricing;

use App\Models\Offer;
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
     * from the result.
     *
     * The database does the picking: a window function ranks each product's
     * offers and only the first of each comes back. That is one query (plus
     * one for the vendors) returning one row per product, however many
     * vendors sell it. SQLite 3.25+, MySQL 8 and PostgreSQL all support it.
     *
     * @param  array<int, int>  $productIds
     * @return Collection<int, Offer> Keyed by product id.
     */
    public function cheapestOffers(array $productIds): Collection
    {
        if ($productIds === []) {
            return new Collection;
        }

        $ranked = Offer::query()
            ->select('offers.*')
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY product_id ORDER BY price, vendor_id) AS price_rank')
            ->whereIn('product_id', $productIds);

        return Offer::query()
            ->fromSub($ranked, 'offers')
            ->where('price_rank', 1)
            ->with('vendor')
            ->get()
            ->keyBy('product_id')
            ->toBase();
    }
}
