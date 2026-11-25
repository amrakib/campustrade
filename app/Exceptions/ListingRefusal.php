<?php

namespace App\Exceptions;

use DomainException;

/** F1: why a listing can't be deleted. Messages are shown to the seller as written. */
class ListingRefusal extends DomainException
{
    public static function activeOrder(): self
    {
        return new self("This listing has an active order, so it can't be deleted.");
    }

    public static function hasHistory(): self
    {
        return new self("This listing has past orders or rentals, so it can't be deleted. Withdraw it instead.");
    }
}
