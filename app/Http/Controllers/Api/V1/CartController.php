<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\Cart\AddCartItemRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Http\Resources\CartResource;
use App\Services\CartService;
use App\Models\User;

class CartController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function show(Request $request): CartResource
    {
        return $this->respond($request->user());
    }

    public function add(AddCartItemRequest $request): CartResource
    {
        $this->cart->add($request->user(), $request->integer('product_id'), $request->integer('quantity'));

        return $this->respond($request->user());
    }

    public function update(UpdateCartItemRequest $request, int $productId): CartResource
    {
        $this->cart->setQuantity($request->user(), $productId, $request->integer('quantity'));

        return $this->respond($request->user());
    }

    public function remove(Request $request, int $productId): CartResource
    {
        $this->cart->remove($request->user(), $productId);

        return $this->respond($request->user());
    }

    public function clear(Request $request): CartResource
    {
        $this->cart->clear($request->user());

        return $this->respond($request->user());
    }

    private function respond(User $user): CartResource
    {
        return new CartResource($user->cartItems()->with('product')->orderBy('id')->get());
    }
}
