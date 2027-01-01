<?php

namespace App\Events;

use App\Models\ServiceBooking;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * F13: a confirmed service booking was cancelled in time (fired after the commit).
 * F20 (wallet) can listen to this: the student is owed $booking->price back.
 */
class ServiceBookingCancelled implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly ServiceBooking $booking) {}
}
