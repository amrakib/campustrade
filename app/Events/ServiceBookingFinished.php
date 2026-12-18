<?php

namespace App\Events;

use App\Models\ServiceBooking;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * F13: the provider closed a session as completed or no-show (fired after the commit).
 * F20 (wallet) can listen to this: the provider earned $booking->price minus commission.
 */
class ServiceBookingFinished implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly ServiceBooking $booking) {}
}
