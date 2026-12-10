<?php

namespace App\Http\Resources;

use App\Data\ProductListing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Prices are strings with two decimals (e.g. "21.50"), never floats.
 *
 * @property ProductListing $resource
 */
class ProductListingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $product = $this->resource->product;
        $offer = $this->resource->cheapestOffer;

        return [
            'id' => $product->id,
            'name' => $product->name,
            'description' => $product->description,
            'image_url' => $product->image_url !== null ? url($product->image_url) : null,
            'category' => [
                'id' => $product->category->id,
                'name' => $product->category->name,
            ],
            'cheapest_offer' => [
                'vendor' => [
                    'id' => $offer->vendor->id,
                    'name' => $offer->vendor->name,
                ],
                'price' => $offer->price,
            ],
            'other_vendors_count' => $this->resource->otherVendorsCount,
        ];
    }
}
