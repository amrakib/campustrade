<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ServiceBookingStatus: string
{
    use EnumHelpers;

    case Booked = 'booked';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';
}
