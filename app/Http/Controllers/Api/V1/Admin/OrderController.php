<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Orders\UpdateOrderStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderIndexRequest;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Http\Resources\Admin\AdminOrderResource;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function index(OrderIndexRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Order::class);

        return AdminOrderResource::collection(
            Order::query()
                ->with('user:id,name,email')
                ->withCount('items')
                ->when($request->enum('status', OrderStatus::class), fn (Builder $query, OrderStatus $status) => $query->where('status', $status->value))
                ->latest('id')
                ->paginate(15)
                ->withQueryString()
        );
    }

    public function show(Order $order): AdminOrderResource
    {
        Gate::authorize('view', $order);

        return new AdminOrderResource($order->load(['items', 'user:id,name,email']));
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order, UpdateOrderStatus $update): AdminOrderResource
    {
        Gate::authorize('updateStatus', $order);

        $order = $update->handle($order, $request->enum('status', OrderStatus::class));

        return new AdminOrderResource($order->load('user:id,name,email'));
    }
}
