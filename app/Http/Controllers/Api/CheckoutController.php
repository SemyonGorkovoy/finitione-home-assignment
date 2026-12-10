<?php

namespace App\Http\Controllers\Api;

use App\Actions\Orders\PlaceOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\CartRequest;
use App\Http\Resources\OrderResource;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    /**
     * Turn the browser's cart into an order, split by vendor.
     */
    public function __invoke(CartRequest $request, #[CurrentUser] User $user, PlaceOrder $placeOrder): JsonResponse
    {
        $order = $placeOrder->handle($user, $request->items());

        return (new OrderResource($order))->response()->setStatusCode(201);
    }
}
