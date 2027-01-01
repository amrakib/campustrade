<?php

namespace App\Exceptions;

use App\Enums\ListingStatus;
use DomainException;

/** F6: why an item can't go in the cart. Messages are shown to the student as written. */
class CartRefusal extends DomainException
{
    /** Admins and suspended students don't buy; $why comes from User::tradeBan(). */
    public static function account(string $why): self
    {
        return new self($why);
    }

    public static function notForSale(): self
    {
        return new self('Only items for sale can go in the cart. Rentals and services are booked instead.');
    }

    public static function unavailable(ListingStatus $status): self
    {
        return new self(match ($status) {
            ListingStatus::Sold => 'This item is already sold.',
            ListingStatus::Reserved => 'Someone is paying for this item right now.',
            default => 'This item is no longer available.',
        });
    }

    public static function ownListing(): self
    {
        return new self("This is your own listing, so you can't add it to your cart.");
    }
}
