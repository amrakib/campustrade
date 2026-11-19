<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum RentalStatus: string
{
    use EnumHelpers;

    case PendingPayment = 'pending_payment';
    case Confirmed = 'confirmed';
    case Active = 'active';       // item picked up
    case Returned = 'returned';   // returned and settled (F12)
    case Cancelled = 'cancelled';

    /** Every status except Cancelled occupies the date range (F11 exclusion constraint). */
    public function blocksDates(): bool
    {
        return $this !== self::Cancelled;
    }
}
