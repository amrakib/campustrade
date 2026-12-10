<?php

namespace App\Policies;

use App\Enums\PaymentStatus;
use App\Models\Rental;
use App\Models\User;

/**
 * F11: a rental is private to its two students. The renter always sees their own booking;
 * the item's owner sees it only once it was paid (unpaid tries are not real bookings).
 */
class RentalPolicy
{
    public function view(User $user, Rental $rental): bool
    {
        return $rental->isRenter($user)
            || ($rental->isOwner($user) && $rental->payment?->status === PaymentStatus::Paid);
    }
}
