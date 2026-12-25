<?php

namespace App\Exceptions;

use DomainException;

/** F18-F20: why a review, report, moderation action, wallet credit or payout was refused. Messages are shown as written. */
class TrustRefusal extends DomainException
{
    public static function because(string $message): self
    {
        return new self($message);
    }
}
