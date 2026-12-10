<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductCategoryResource;
use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    /**
     * The categories with products on sale, by name, each with how many.
     * The shop shows them as filter badges.
     */
    public function index(): AnonymousResourceCollection
    {
        $onSale = fn (Builder $products) => $products->has('offers');

        $categories = ProductCategory::query()
            ->whereHas('products', $onSale)
            ->withCount(['products' => $onSale])
            ->orderBy('name')
            ->get();

        return ProductCategoryResource::collection($categories);
    }
}
