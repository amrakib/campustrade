<?php

namespace App\Exceptions;

use DomainException;

/** F12: the rental moved on (or the viewer may not do this) since the page was loaded. */
class RentalChanged extends DomainException
{
    public static function stale(): self
    {
        return new self("This rental has changed since you opened the page, so that action isn't available any more.");
    }
}
