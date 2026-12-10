<?php

namespace App\Models;

use Brick\Math\BigDecimal;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * The main order: one per checkout, split into one sub-order per vendor.
 *
 * @property int $id
 * @property int $user_id
 * @property string $total Decimal string with two places, e.g. "132.85": what was charged, after discounts.
 * @property string $discount_total Decimal string with two places: the sum of its items' discounts.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'total', 'discount_total'])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'discount_total' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<SubOrder, $this>
     */
    public function subOrders(): HasMany
    {
        return $this->hasMany(SubOrder::class);
    }

    /**
     * The total before discounts.
     */
    public function subtotal(): BigDecimal
    {
        return BigDecimal::of($this->total)->plus($this->discount_total);
    }
}
