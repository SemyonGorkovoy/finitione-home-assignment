<?php

namespace App\Http\Resources;

use App\Data\CartQuote;
use App\Http\Resources\Concerns\PresentsDiscountTotal;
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
            'vendors' => array_values(array_map(fn (CartQuote $vendorQuote) => [
                'vendor' => [
                    'id' => $vendorQuote->lines[0]->offer->vendor->id,
                    'name' => $vendorQuote->lines[0]->offer->vendor->name,
                ],
                ...$this->totals($vendorQuote),
            ], $this->resource->byVendor())),
            ...$this->totals($this->resource),
        ];
    }

    /**
     * @return array{subtotal: string, discount_total: string|null, total: string}
     */
    private function totals(CartQuote $quote): array
    {
        return [
            'subtotal' => (string) $quote->subtotal()->toScale(2),
            'discount_total' => $this->discountTotal($quote->discountTotal()),
            'total' => (string) $quote->total()->toScale(2),
        ];
    }
}
