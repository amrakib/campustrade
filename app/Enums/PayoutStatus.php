<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum PayoutStatus: string
{
    use EnumHelpers;

    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
