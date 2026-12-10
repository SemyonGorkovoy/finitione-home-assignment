<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\PresentsDiscountTotal;
use App\Models\SubOrder;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property SubOrder $resource
 */
class SubOrderResource extends JsonResource
{
    use PresentsDiscountTotal;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'vendor' => [
                'id' => $this->resource->vendor->id,
                'name' => $this->resource->vendor->name,
            ],
            'subtotal' => Money::format($this->resource->subtotal()),
            'discount_total' => $this->discountTotal($this->resource->discount_total),
            'total' => $this->resource->total,
            'notified_at' => $this->resource->notified_at?->toIso8601String(),
            'items' => OrderItemResource::collection($this->resource->items),
        ];
    }
}
