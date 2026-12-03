<?php

namespace App\Listeners;

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Services\LiveUpdates;
use App\Services\NotificationService;

/**
 * F8/F10 live: an order changed, so its buyer's and seller's pages refresh, and whoever has to act next gets a
 * message. Its listings changed too (reserved, sold or back on sale), so anyone viewing them sees it. After the commit.
 */
class PushOrderUpdate
{
    public function __construct(
        private readonly LiveUpdates $live,
        private readonly NotificationService $notifications,
    ) {}

    public function handle(OrderStatusChanged $event): void
    {
        $order = $event->order->loadMissing(['items', 'buyer', 'seller']);
        $this->live->listings($order->items->pluck('listing_id'));

        if ($event->from === OrderStatus::PendingPayment && $order->status === OrderStatus::Cancelled) {
            return; // an unpaid checkout ran out: the seller never saw it, and the buyer is on the payment result page
        }

        $number = $order->number;
        [$to, $message] = match ($order->status) {
            OrderStatus::Placed => [$order->seller, "New order {$number} from {$order->buyer->name}. Confirm it to get a handover code."],
            OrderStatus::Confirmed => [$order->buyer, "{$order->seller->name} confirmed {$number}. Your handover code is ready."],
            OrderStatus::HandedOver => [$order->buyer, "{$number} was handed over. Let us know you got it."],
            OrderStatus::Completed => [$order->seller, "{$number} is complete."],
            OrderStatus::Cancelled => [null, "{$number} was cancelled."], // both hear it
            default => [null, null],
        };

        foreach ([$order->buyer, $order->seller] as $user) {
            // F17: whoever is read the message also gets it in their notification centre (stored before the counts go out).
            if ($message !== null && ($to === null || $to->is($user))) {
                // Email only what needs acting on away from the app: a new paid order (seller) and a cancellation (both).
                $email = in_array($order->status, [OrderStatus::Placed, OrderStatus::Cancelled], true);
                $this->notifications->notify($user, 'order', "Order {$number}", $message, route('orders.show', $order), toast: false, email: $email);
            }

            $this->live->user($user, ['order:'.$number, 'orders'], $to === null || $to->is($user) ? $message : null, route('orders.show', $order));
        }
    }
}
