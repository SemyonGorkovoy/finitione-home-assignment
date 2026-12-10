<?php

namespace App\Http\Resources;

use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A category the shop can filter by, with how many of its products are on
 * sale (have at least one offer).
 *
 * @property ProductCategory $resource
 */
class ProductCategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'products_count' => $this->resource->products_count ?? 0,
        ];
    }
}
