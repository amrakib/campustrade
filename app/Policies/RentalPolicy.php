<?php

namespace App\Policies;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Models\Rental;
use App\Models\User;

/**
 * F11 / F12: a rental is private to its two students. The renter always sees their own booking;
 * the item's owner sees it only once it was paid (unpaid tries are not real bookings).
 */
class RentalPolicy
{
    public function view(User $user, Rental $rental): bool
    {
        return $rental->isRenter($user)
            || ($rental->isOwner($user) && $rental->payment?->status === PaymentStatus::Paid);
    }

    /** F12: the owner hands the item over, from the first rental day on. */
    public function pickUp(User $user, Rental $rental): bool
    {
        return $rental->isOwner($user)
            && $rental->status === RentalStatus::Confirmed
            && $rental->start_date->lte(today());
    }

    /** F12: the owner checks the item back in and settles the deposit, once. */
    public function settle(User $user, Rental $rental): bool
    {
        return $rental->isOwner($user) && $rental->status === RentalStatus::Active;
    }
}
