<?php

namespace App\Models;

use Brick\Math\BigDecimal;
use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One line of a sub-order, with the price copied at checkout.
 *
 * @property int $id
 * @property int $sub_order_id
 * @property int $product_id
 * @property int $quantity
 * @property string $unit_price Decimal string with two places, copied from the offer.
 * @property string $line_total Decimal string with two places: what was charged, unit_price × quantity minus discount_amount.
 * @property int|null $discount_rule_id The deal that gave the discount; null without one, or once the deal is deleted.
 * @property string|null $discount_name The deal's name, copied at checkout.
 * @property string $discount_amount Decimal string with two places; "0.00" without a discount.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['sub_order_id', 'product_id', 'quantity', 'unit_price', 'line_total', 'discount_rule_id', 'discount_name', 'discount_amount'])]
class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'discount_amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<SubOrder, $this>
     */
    public function subOrder(): BelongsTo
    {
        return $this->belongsTo(SubOrder::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<DiscountRule, $this>
     */
    public function discountRule(): BelongsTo
    {
        return $this->belongsTo(DiscountRule::class);
    }

    /**
     * Unit price × quantity, before the discount.
     */
    public function subtotal(): BigDecimal
    {
        return BigDecimal::of($this->unit_price)->multipliedBy($this->quantity);
    }
}
