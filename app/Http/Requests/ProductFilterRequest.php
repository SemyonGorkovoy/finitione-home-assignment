<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The product list's filter, from the query string:
 * `?categories[]=1&categories[]=3` lists only products in those categories.
 * No categories lists them all. The product API and the shop page both
 * take it.
 */
class ProductFilterRequest extends FormRequest
{
    public const int MAX_CATEGORIES = 50;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'categories' => ['sometimes', 'list', 'max:'.self::MAX_CATEGORIES],
            // No `exists` rule: an unknown category just matches no products.
            'categories.*' => ['integer', 'min:1', 'distinct'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    /**
     * The categories to list, as integer ids; empty for all of them.
     *
     * @return list<int>
     */
    public function categoryIds(): array
    {
        return array_values(array_map(intval(...), $this->array('categories')));
    }
}
