<?php

namespace App\Exceptions;

use DomainException;

/** F13: an action on a service booking that the rules don't allow; the message is shown to the student. */
class ServiceBookingRefusal extends DomainException
{
    public static function tooLate(): self
    {
        $hours = (int) config('campustrade.service_cancel_cutoff_hours');

        return new self("A session can't be cancelled within {$hours} hours of its start.");
    }

    public static function stale(): self
    {
        return new self("This booking has changed since you opened the page, so that action isn't available any more.");
    }
}
