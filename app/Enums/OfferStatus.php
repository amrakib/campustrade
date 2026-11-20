<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum OfferStatus: string
{
    use EnumHelpers;

    case Pending = 'pending';
    case Countered = 'countered';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Expired = 'expired';
    case Withdrawn = 'withdrawn';
    case Used = 'used';
}
