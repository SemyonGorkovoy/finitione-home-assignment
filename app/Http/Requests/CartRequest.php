<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The cart as the browser sends it: items: [{product_id, quantity}].
 * The cart quote and checkout both take this body. The client never sends
 * prices or vendors; the server picks them.
 */
class CartRequest extends FormRequest
{
    public const int MAX_LINES = 100;

    public const int MAX_QUANTITY = 99;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'list', 'min:1', 'max:'.self::MAX_LINES],
            'items.*' => ['required', 'array'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.self::MAX_QUANTITY],
        ];
    }

    /**
     * The cart page shows these next to the line they belong to.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.*.product_id.exists' => 'This product is no longer available.',
        ];
    }

    /**
     * The validated items, with integer ids and quantities.
     *
     * @return list<array{product_id: int, quantity: int}>
     */
    public function items(): array
    {
        return array_values($this->collect('items')
            ->keys()
            ->map(fn (int|string $index) => [
                'product_id' => $this->integer("items.{$index}.product_id"),
                'quantity' => $this->integer("items.{$index}.quantity"),
            ])
            ->all());
    }
}
