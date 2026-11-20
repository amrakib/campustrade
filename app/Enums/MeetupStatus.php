<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum MeetupStatus: string
{
    use EnumHelpers;

    case Proposed = 'proposed';
    case Agreed = 'agreed';
    case Cancelled = 'cancelled';
}
