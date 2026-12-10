<?php

namespace App\Http\Resources;

use App\Data\CartQuote;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Prices are strings with two decimals (e.g. "21.50"), never floats.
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
            'total' => (string) $this->resource->total()->toScale(2),
        ];
    }
}
