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

    /** The statuses that occupy their dates; the same rule as the rentals_no_overlap constraint (F11). @return list<self> */
    public static function blocking(): array
    {
        return [self::PendingPayment, self::Confirmed, self::Active];
    }
}
