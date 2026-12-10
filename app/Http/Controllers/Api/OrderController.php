<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;

class OrderController extends Controller
{
    /**
     * One of the customer's orders, with its sub-orders and items. The route
     * checks ownership through OrderPolicy.
     */
    public function show(Order $order): OrderResource
    {
        return new OrderResource($order->load(['subOrders.vendor', 'subOrders.items.product']));
    }
}
