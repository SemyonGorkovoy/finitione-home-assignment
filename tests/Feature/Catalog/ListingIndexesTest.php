<?php

use Illuminate\Support\Facades\Schema;

/*
| The product listing (App\Queries\ProductListings) pages through products
| ordered by name then id, optionally filtered by category, and looks up
| offers by product. These indexes keep that from sorting or scanning whole
| tables as the catalog grows.
*/
test('the indexes the product listing relies on exist', function (string $table, array $columns) {
    $indexed = collect(Schema::getIndexes($table))->pluck('columns');

    expect($indexed)->toContain($columns);
})->with([
    'all products, in order' => ['products', ['name', 'id']],
    'one category, in order' => ['products', ['product_category_id', 'name', 'id']],
    'offers by product, cheapest first' => ['offers', ['product_id', 'price', 'vendor_id']],
]);
