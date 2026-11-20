<?php

namespace App\Exceptions;

use DomainException;

/** F8: the order moved on (another tab, the other party) before this action landed. */
class OrderChanged extends DomainException
{
    public static function stale(): self
    {
        return new self('This order changed while you were looking at it.');
    }
}
