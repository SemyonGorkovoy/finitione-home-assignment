<?php

namespace App\Http\Resources;

use App\Data\CartQuote;
use App\Data\VendorQuote;
use App\Http\Resources\Concerns\PresentsDiscountTotal;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Prices are strings with two decimals (e.g. "21.50"), never floats.
 * Every total comes as `subtotal` (before discounts), `discount_total`
 * (null when nothing is discounted) and
 * `total` (what the customer pays), so the browser never adds amounts.
 * `vendors` lists each winning vendor once, in the order they first appear
 * in the cart: the sub-orders checkout would create.
 *
 * @property CartQuote $resource
 */
class CartQuoteResource extends JsonResource
{
    use PresentsDiscountTotal;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'lines' => CartLineResource::collection($this->resource->lines),
            'vendors' => array_map(fn (VendorQuote $share) => [
                'vendor' => [
                    'id' => $share->vendor->id,
                    'name' => $share->vendor->name,
                ],
                ...$this->totals($share->quote),
            ], $this->resource->byVendor()),
            ...$this->totals($this->resource),
        ];
    }

    /**
     * @return array{subtotal: string, discount_total: string|null, total: string}
     */
    private function totals(CartQuote $quote): array
    {
        return [
            'subtotal' => Money::format($quote->subtotal()),
            'discount_total' => $this->discountTotal($quote->discountTotal()),
            'total' => Money::format($quote->total()),
        ];
    }
}
