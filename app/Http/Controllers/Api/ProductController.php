<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductFilterRequest;
use App\Http\Resources\ProductListingResource;
use App\Queries\ProductListings;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    /**
     * One page (`?page=N`) of the products on sale, each with its cheapest
     * offer, optionally only from some categories (`?categories[]=1`). The
     * response carries Laravel's pagination `meta` and `links`.
     */
    public function index(ProductFilterRequest $request, ProductListings $listings): AnonymousResourceCollection
    {
        return ProductListingResource::collection($listings->page($request->categoryIds()));
    }
}
