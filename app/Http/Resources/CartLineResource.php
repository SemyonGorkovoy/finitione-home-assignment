<?php

namespace App\Http\Resources;

use App\Data\CartLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Carries the product's name and image too, because the browser's cart
 * holds only ids and quantities.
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
                'image_url' => $product->image_url !== null ? url($product->image_url) : null,
            ],
            'vendor' => [
                'id' => $vendor->id,
                'name' => $vendor->name,
            ],
            'quantity' => $line->quantity,
            'unit_price' => (string) $line->unitPrice()->toScale(2),
            'line_total' => (string) $line->lineTotal()->toScale(2),
        ];
    }
}
