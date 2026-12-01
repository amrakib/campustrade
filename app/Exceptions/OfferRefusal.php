<?php

namespace App\Exceptions;

use App\Services\CartSummary;
use DomainException;

/** F9: why an offer action can't go ahead. Messages are shown to the student as written. */
class OfferRefusal extends DomainException
{
    public static function notAllowed(): self
    {
        return new self("You can't make an offer on this listing.");
    }

    public static function alreadyOpen(): self
    {
        return new self('You already have an offer on this listing. Wait for the answer, or withdraw it first.');
    }

    public static function agreed(): self
    {
        return new self('You already have an agreed price on this listing. Add it to your cart to buy at that price.');
    }

    public static function tooHigh(string $price): self
    {
        return new self('An offer must be below the price of '.CartSummary::moneyFromDecimal($price).'. At that price, just add it to your cart.');
    }

    public static function counterRange(string $offer, string $price): self
    {
        return new self('A counter must be above the offer of '.CartSummary::moneyFromDecimal($offer).' and below the price of '.CartSummary::moneyFromDecimal($price).'.');
    }

    public static function stale(): self
    {
        return new self('This offer has already been answered or has expired.');
    }

    public static function notOnSale(): self
    {
        return new self('This item is no longer on sale, so its offers are closed.');
    }
}
