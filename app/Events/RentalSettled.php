<?php

namespace App\Events;

use App\Models\Rental;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * F12: a rental was returned and its deposit settled (fired after the commit).
 * F20 (wallet) can listen to this: the renter is owed $rental->deposit_refund, and the owner
 * earned rental_amount minus commission, plus the late and damage fees kept from the deposit.
 */
class RentalSettled implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly Rental $rental) {}
}
