<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

/**
 * F8 rule A: the seller confirms, hands over and may cancel before handover;
 * the buyer may cancel only before the seller confirms, and confirms receipt.
 * Unpaid (pending_payment) orders are not real yet: nobody sees or acts on them.
 */
class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $order->status !== OrderStatus::PendingPayment
            && ($this->isBuyer($user, $order) || $this->isSeller($user, $order));
    }

    public function confirm(User $user, Order $order): bool
    {
        return $this->isSeller($user, $order) && $order->status === OrderStatus::Placed;
    }

    public function handOver(User $user, Order $order): bool
    {
        return $this->isSeller($user, $order) && $order->status === OrderStatus::Confirmed;
    }

    public function cancel(User $user, Order $order): bool
    {
        return match (true) {
            $this->isSeller($user, $order) => in_array($order->status, [OrderStatus::Placed, OrderStatus::Confirmed], true),
            $this->isBuyer($user, $order) => $order->status === OrderStatus::Placed,
            default => false,
        };
    }

    public function complete(User $user, Order $order): bool
    {
        return $this->isBuyer($user, $order) && $order->status === OrderStatus::HandedOver;
    }

    private function isBuyer(User $user, Order $order): bool
    {
        return $order->buyer_id === $user->id;
    }

    private function isSeller(User $user, Order $order): bool
    {
        return $order->seller_id === $user->id;
    }
}
