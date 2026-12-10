<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Inertia\Inertia;
use Inertia\Response;

class OrderPageController extends Controller
{
    /**
     * The order page. It gets only the order id and loads the order from
     * GET /api/orders/{order}, like the other shop screens load theirs.
     * The route checks ownership, so another user's order is a 403 page.
     */
    public function __invoke(Order $order): Response
    {
        return Inertia::render('orders/show', [
            'orderId' => $order->id,
        ]);
    }
}
