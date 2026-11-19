<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ListingType: string
{
    use EnumHelpers;

    case Sale = 'sale';
    case Rent = 'rent';
    case Service = 'service';
}
