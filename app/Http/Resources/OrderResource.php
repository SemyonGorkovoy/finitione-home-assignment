<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\PresentsDiscountTotal;
use App\Models\Order;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An order with its vendor sub-orders and their items. Expects
 * subOrders.vendor and subOrders.items.product to be loaded.
 * Amounts are strings with two decimals (e.g. "21.50"), never floats.
 * `total` is what was charged; `subtotal` is before discounts.
 *
 * @property Order $resource
 */
class OrderResource extends JsonResource
{
    use PresentsDiscountTotal;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'subtotal' => Money::format($this->resource->subtotal()),
            'discount_total' => $this->discountTotal($this->resource->discount_total),
            'total' => $this->resource->total,
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'sub_orders' => SubOrderResource::collection($this->resource->subOrders),
        ];
    }
}
