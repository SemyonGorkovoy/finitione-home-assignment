<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductFilterRequest;
use App\Http\Resources\ProductListingResource;
use App\Queries\ProductListings;
use Inertia\Inertia;
use Inertia\Response;

class ShopPageController extends Controller
{
    /**
     * The shop, with the products as an infinite-scroll prop: the first
     * visit renders the page named by `?page=N`, and the page's
     * <InfiniteScroll> fetches the pages before and after it as the
     * customer scrolls, appending them to the list. `?categories[]=N`
     * narrows the list; the page's category badges set it, so each filter
     * change is a browser history entry.
     */
    public function __invoke(ProductFilterRequest $request, ProductListings $listings): Response
    {
        $categoryIds = $request->categoryIds();

        return Inertia::render('shop', [
            'products' => Inertia::scroll(
                fn () => ProductListingResource::collection($listings->page($categoryIds)),
            ),
        ]);
    }
}
