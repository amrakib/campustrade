<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum WantedRequestStatus: string
{
    use EnumHelpers;

    case Open = 'open';
    case Fulfilled = 'fulfilled';
    case Closed = 'closed';
    case Expired = 'expired';
}
