<?php

namespace App\Http\Resources;

use App\Data\CartLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Carries the product's name and image too, because the browser's cart
 * holds only ids and quantities. `subtotal` is before the discount,
 * `line_total` after it; `discount` is null when no deal applies.
 *
 * @property CartLine $resource
 */
class CartLineResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $line = $this->resource;
        $product = $line->product;
        $vendor = $line->offer->vendor;

        return [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'image_url' => $product->imageUrl(),
            ],
            'vendor' => [
                'id' => $vendor->id,
                'name' => $vendor->name,
            ],
            'quantity' => $line->quantity,
            'unit_price' => (string) $line->unitPrice()->toScale(2),
            'subtotal' => (string) $line->subtotal()->toScale(2),
            'discount' => $line->discount === null ? null : [
                'name' => $line->discount->deal->name,
                'amount' => (string) $line->discount->amount->toScale(2),
            ],
            'line_total' => (string) $line->lineTotal()->toScale(2),
        ];
    }
}
