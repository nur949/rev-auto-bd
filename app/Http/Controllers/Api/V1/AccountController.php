<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Resources\UserResource;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AccountController extends Controller
{
    /**
     * Orders placed by the signed in customer.
     */
    public function orders(Request $request): AnonymousResourceCollection
    {
        return OrderResource::collection(
            $request->user()->orders()->withCount('items')->latest()->paginate(10)
        );
    }

    /**
     * One of the customer's orders.
     */
    public function order(Request $request, Order $order): OrderResource
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        return new OrderResource($order->load('items.product'));
    }

    /**
     * Update name and phone.
     */
    public function update(Request $request): UserResource
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'regex:/^(\+?88)?01[3-9]\d{8}$/'],
        ]);

        $request->user()->update($data);

        return new UserResource($request->user());
    }
}
