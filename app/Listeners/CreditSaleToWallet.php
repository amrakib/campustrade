<?php

namespace App\Listeners;

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Models\User;
use App\Services\CartSummary;
use App\Services\NotificationService;
use App\Services\WalletService;

/**
 * F20: when an order completes, make sure the seller was paid and tell them. OrderService already credits the
 * wallet inside the completing transaction; creditSale() does nothing a second time, so this is also the safety net
 * for any other way an order might become completed. It runs after the commit (OrderStatusChanged is delivered then).
 */
class CreditSaleToWallet
{
    public function __construct(
        private readonly WalletService $wallets,
        private readonly NotificationService $notifications,
    ) {}

    public function handle(OrderStatusChanged $event): void
    {
        $order = $event->order;

        if ($order->status !== OrderStatus::Completed) {
            return;
        }

        $this->wallets->creditSale($order); // no-op when OrderService already did it

        $net = CartSummary::poisha($order->subtotal) - CartSummary::poisha($order->commission_amount);

        if ($net > 0 && ($seller = User::query()->find($order->seller_id))) {
            $this->notifications->notify(
                $seller, 'wallet', 'You earned '.CartSummary::money($net),
                "Order {$order->number} is complete. It is in your wallet.", route('wallet.show'), toast: false,
            );
        }
    }
}
