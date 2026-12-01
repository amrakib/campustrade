<?php

namespace App\Exceptions;

use DomainException;

/** F10: the seller typed a code that isn't the buyer's, or too many wrong codes have locked the handover. */
class HandoverCodeWrong extends DomainException
{
    public static function wrong(int $triesLeft): self
    {
        return new self($triesLeft > 0
            ? "That code doesn't match. {$triesLeft} ".($triesLeft === 1 ? 'try' : 'tries').' left.'
            : self::lockedMessage());
    }

    public static function locked(): self
    {
        return new self(self::lockedMessage());
    }

    private static function lockedMessage(): string
    {
        return 'Handover is locked after too many wrong codes. Cancel the order to refund the buyer.';
    }
}
