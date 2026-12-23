<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $actor): bool
    {
        return in_array($actor->role, ['owner', 'cashier', 'kitchen', 'waiter'], true);
    }

    public function createPos(User $actor): bool
    {
        return in_array($actor->role, ['owner', 'cashier'], true);
    }

    public function confirmPayment(User $actor, Order $order): bool
    {
        if (! in_array($actor->role, ['owner', 'cashier', 'waiter'], true)) {
            return false;
        }

        return ! $order->is_continued && ! in_array($order->order_status, ['completed', 'cancelled'], true);
    }

    public function updateKitchenStatus(User $actor, Order $order): bool
    {
        if (! in_array($actor->role, ['owner', 'cashier', 'kitchen'], true)) {
            return false;
        }

        return $order->is_continued && ! in_array($order->order_status, ['completed', 'cancelled'], true);
    }
}
