<?php

namespace App\Policies;

use App\Enums\MeetupStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

/**
 * F8 rule A: the seller confirms, hands over and may cancel before handover;
 * the buyer may cancel only before the seller confirms, and confirms receipt.
 * Orders that were never placed (unpaid or abandoned checkouts) are not real: nobody sees or acts on them.
 */
class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return ($this->isBuyer($user, $order) || $this->isSeller($user, $order))
            && $order->hasBeenPlaced();
    }

    public function confirm(User $user, Order $order): bool
    {
        return $this->isSeller($user, $order) && $order->status === OrderStatus::Placed;
    }

    /** F10: with the buyer's code; five wrong codes lock it. */
    public function handOver(User $user, Order $order): bool
    {
        return $this->isSeller($user, $order) && $order->status === OrderStatus::Confirmed && ! $order->isHandoverLocked();
    }

    public function cancel(User $user, Order $order): bool
    {
        return match (true) {
            $this->isSeller($user, $order) => in_array($order->status, [OrderStatus::Placed, OrderStatus::Confirmed], true),
            $this->isBuyer($user, $order) => $order->status === OrderStatus::Placed,
            default => false,
        };
    }

    /** F10: either party proposes a meetup while the order waits for handover. */
    public function arrangeMeetup(User $user, Order $order): bool
    {
        return ($this->isBuyer($user, $order) || $this->isSeller($user, $order)) && $order->status === OrderStatus::Confirmed;
    }

    /** F10: the other party agrees to the proposal; you can't agree to your own. */
    public function agreeMeetup(User $user, Order $order): bool
    {
        return $this->arrangeMeetup($user, $order)
            && $order->meetup?->status === MeetupStatus::Proposed
            && $order->meetup->proposed_by !== $user->id;
    }

    public function complete(User $user, Order $order): bool
    {
        return $this->isBuyer($user, $order) && $order->status === OrderStatus::HandedOver;
    }

    /** F18: the buyer of a completed order reviews its seller, once. */
    public function review(User $user, Order $order): bool
    {
        return $this->isBuyer($user, $order)
            && $order->status === OrderStatus::Completed
            && ! $user->isSuspended()
            && ! $order->review()->exists();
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
