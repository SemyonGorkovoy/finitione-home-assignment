<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An order with its vendor sub-orders and their items. Expects
 * subOrders.vendor and subOrders.items.product to be loaded.
 * Amounts are strings with two decimals (e.g. "21.50"), never floats.
 *
 * @property Order $resource
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'total' => $this->resource->total,
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'sub_orders' => SubOrderResource::collection($this->resource->subOrders),
        ];
    }
}
