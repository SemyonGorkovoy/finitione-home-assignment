<?php

namespace App\Models;

use Brick\Math\BigDecimal;
use Database\Factories\SubOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One vendor's part of an order.
 *
 * @property int $id
 * @property int $order_id
 * @property int $vendor_id
 * @property string $total Decimal string with two places, e.g. "43.00": what was charged, after discounts.
 * @property string $discount_total Decimal string with two places: the sum of its items' discounts.
 * @property Carbon|null $notified_at Set by NotifyVendorJob once the vendor is notified.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['order_id', 'vendor_id', 'total', 'discount_total', 'notified_at'])]
class SubOrder extends Model
{
    /** @use HasFactory<SubOrderFactory> */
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
            'notified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Vendor, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * The total before discounts.
     */
    public function subtotal(): BigDecimal
    {
        return BigDecimal::of($this->total)->plus($this->discount_total);
    }
}
