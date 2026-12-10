<?php

namespace App\Http\Resources;

use App\Data\CartQuote;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Prices are strings with two decimals (e.g. "21.50"), never floats.
 * `vendors` lists each winning vendor once, in the order they first appear
 * in the cart, with the subtotal of their lines.
 *
 * @property CartQuote $resource
 */
class CartQuoteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'lines' => CartLineResource::collection($this->resource->lines),
            // The sub-orders checkout would create, so the review screen can
            // show each vendor's subtotal without adding amounts itself.
            'vendors' => array_values(array_map(fn (CartQuote $vendorQuote) => [
                'vendor' => [
                    'id' => $vendorQuote->lines[0]->offer->vendor->id,
                    'name' => $vendorQuote->lines[0]->offer->vendor->name,
                ],
                'subtotal' => (string) $vendorQuote->total()->toScale(2),
            ], $this->resource->byVendor())),
            'total' => (string) $this->resource->total()->toScale(2),
        ];
    }
}
