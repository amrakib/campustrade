<?php

namespace App\Exceptions;

use DomainException;

/** F1: the listing moved on (a buyer started paying, another tab) before this action landed. */
class ListingChanged extends DomainException
{
    public static function stale(): self
    {
        return new self('This listing changed while you were looking at it.');
    }
}
