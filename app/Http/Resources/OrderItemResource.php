<?php

namespace App\Http\Resources;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property OrderItem $resource
 */
class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $product = $this->resource->product;

        return [
            'id' => $this->resource->id,
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'image_url' => $product->imageUrl(),
            ],
            'quantity' => $this->resource->quantity,
            'unit_price' => $this->resource->unit_price,
            'line_total' => $this->resource->line_total,
        ];
    }
}
