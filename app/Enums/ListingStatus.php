<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ListingStatus: string
{
    use EnumHelpers;

    case Active = 'active';
    case Reserved = 'reserved';   // held during checkout payment (F7)
    case Sold = 'sold';
    case Withdrawn = 'withdrawn';
    case Expired = 'expired';     // 30 days without renewal (F4)
    case Removed = 'removed';     // removed by an admin (F19)
}
