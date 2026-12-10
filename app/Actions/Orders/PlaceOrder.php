<?php

namespace App\Actions\Orders;

use App\Actions\Cart\QuoteCart;
use App\Data\CartLine;
use App\Jobs\NotifyVendorJob;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turns a cart into an order: one main order, one sub-order per winning
 * vendor, and order items with their prices and discounts copied. Then
 * queues one vendor notification per sub-order.
 */
class PlaceOrder
{
    public function __construct(
        private QuoteCart $quoteCart,
    ) {}

    /**
     * @param  list<array{product_id: int, quantity: int}>  $items  Validated cart items.
     * @return Order With subOrders.vendor and subOrders.items.product loaded.
     *
     * @throws ValidationException When a product has no offer left.
     */
    public function handle(User $user, array $items): Order
    {
        // One transaction, so a failure leaves no partial order. The jobs are
        // queued after commit (ShouldQueueAfterCommit), so a rolled-back
        // order notifies no one.
        $order = DB::transaction(function () use ($user, $items) {
            $quote = $this->quoteCart->handle($user, $items);

            $order = $user->orders()->create([
                'total' => (string) $quote->total()->toScale(2),
                'discount_total' => (string) $quote->discountTotal()->toScale(2),
            ]);

            foreach ($quote->byVendor() as $share) {
                $vendorQuote = $share->quote;

                $subOrder = $order->subOrders()->create([
                    'vendor_id' => $share->vendor->id,
                    'total' => (string) $vendorQuote->total()->toScale(2),
                    'discount_total' => (string) $vendorQuote->discountTotal()->toScale(2),
                ]);

                $subOrder->items()->createMany(array_map(fn (CartLine $line) => [
                    'product_id' => $line->product->id,
                    'quantity' => $line->quantity,
                    'unit_price' => (string) $line->unitPrice()->toScale(2),
                    'line_total' => (string) $line->lineTotal()->toScale(2),
                    'discount_rule_id' => $line->discount?->deal->id,
                    'discount_name' => $line->discount?->deal->name,
                    'discount_amount' => (string) $line->discountAmount()->toScale(2),
                ], $vendorQuote->lines));

                NotifyVendorJob::dispatch($subOrder);
            }

            return $order;
        });

        return $order->load(['subOrders.vendor', 'subOrders.items.product']);
    }
}
