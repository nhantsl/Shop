<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateOrderStatus
{
    public function __construct(private CancelOrder $cancel) {}

    public function handle(Order $order, OrderStatus $status): Order
    {
        // Hủy đơn cần hoàn lại tồn kho nên dùng chung logic với CancelOrder.
        if ($status === OrderStatus::Cancelled) {
            return $this->cancel->handle($order);
        }

        return DB::transaction(function () use ($order, $status) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $order->status->canTransitionTo($status)) {
                throw ValidationException::withMessages([
                    'status' => "Không thể chuyển đơn từ {$order->status->value} sang {$status->value}.",
                ]);
            }

            $order->update(['status' => $status]);

            return $order->load('items');
        });
    }
}
