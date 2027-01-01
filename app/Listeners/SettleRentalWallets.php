<?php

namespace App\Listeners;

use App\Enums\RentalStatus;
use App\Events\RentalSettled;
use App\Models\User;
use App\Services\CartSummary;
use App\Services\NotificationService;
use App\Services\WalletService;

/**
 * F20: when a rental is settled, make sure the owner was paid and the deposit went back, and tell the owner.
 * RentalReturnService already does the money inside the settling transaction; settleRental() does nothing a second
 * time, so this is also the safety net. It runs after the commit. (The renter already gets "Deposit settled".)
 */
class SettleRentalWallets
{
    public function __construct(
        private readonly WalletService $wallets,
        private readonly NotificationService $notifications,
    ) {}

    public function handle(RentalSettled $event): void
    {
        $rental = $event->rental;

        if ($rental->status !== RentalStatus::Returned) {
            return;
        }

        $this->wallets->settleRental($rental); // no-op when it was already done

        $shares = $this->wallets->rentalShares($rental);

        if ($shares['owner'] > 0 && ($owner = User::query()->find($shares['owner_id']))) {
            $this->notifications->notify(
                $owner, 'wallet', 'You earned '.CartSummary::money($shares['owner']),
                "The rental of {$shares['title']} is settled. It is in your wallet.", route('wallet.show'), toast: false,
            );
        }
    }
}
