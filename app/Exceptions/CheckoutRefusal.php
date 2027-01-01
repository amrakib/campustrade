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

    /** Admins and suspended students don't buy; $why comes from User::tradeBan(). */
    public static function account(string $why): self
    {
        return new self($why);
    }

    public static function totalChanged(string $newTotal): self
    {
        return new self("Prices changed while you were checking out. The new total is {$newTotal}. Check it and pay again.");
    }
}
