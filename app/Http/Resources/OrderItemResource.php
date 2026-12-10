<?php

namespace App\Http\Resources;

use App\Models\OrderItem;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * `subtotal` is before the discount, `line_total` after it (what was
 * charged). `discount` is null when no deal applied; its name was copied at
 * checkout, so it survives the deal being renamed or deleted.
 *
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
            'subtotal' => Money::format($this->resource->subtotal()),
            'discount' => $this->resource->discount_name === null ? null : [
                'name' => $this->resource->discount_name,
                'amount' => $this->resource->discount_amount,
            ],
            'line_total' => $this->resource->line_total,
        ];
    }
}
