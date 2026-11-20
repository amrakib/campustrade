<?php

namespace App\Exceptions;

use DomainException;

/** F7: why a checkout can't start. Messages are shown to the student as written. */
class CheckoutRefusal extends DomainException
{
    public static function empty(): self
    {
        return new self('Your cart has nothing that can be bought right now.');
    }

    /** @param  list<string>  $titles */
    public static function changed(array $titles): self
    {
        return new self('Some items changed while you were checking out: '.implode(', ', $titles).'. Check the new total and pay again.');
    }

    public static function suspended(): self
    {
        return new self("Your account is suspended, so you can't buy right now.");
    }

    public static function totalChanged(string $newTotal): self
    {
        return new self("Prices changed while you were checking out. The new total is {$newTotal}. Check it and pay again.");
    }
}
