<?php

namespace App\Jobs;

use App\Models\OrderItem;
use App\Models\SubOrder;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Tells a vendor about their part of a new order. The notification is
 * simulated: it is written to the application log (storage/logs/laravel.log).
 *
 * Queued only after the order's transaction commits, so a rolled-back order
 * sends nothing.
 */
class NotifyVendorJob implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(
        public SubOrder $subOrder,
    ) {}

    public function handle(): void
    {
        $subOrder = $this->subOrder;

        // A retried job must not notify the vendor twice.
        if ($subOrder->notified_at !== null) {
            return;
        }

        $subOrder->loadMissing(['vendor', 'items.product']);

        Log::info("Vendor notified: sub-order {$subOrder->id} for {$subOrder->vendor->name}", [
            'vendor' => [
                'id' => $subOrder->vendor->id,
                'name' => $subOrder->vendor->name,
                'email' => $subOrder->vendor->email,
            ],
            'order_id' => $subOrder->order_id,
            'sub_order_id' => $subOrder->id,
            'lines' => $subOrder->items->map(fn (OrderItem $item) => [
                'product_id' => $item->product_id,
                'product' => $item->product->name,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'line_total' => $item->line_total,
            ])->all(),
            'total' => $subOrder->total,
        ]);

        $subOrder->update(['notified_at' => now()]);
    }
}
