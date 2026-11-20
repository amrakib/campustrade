<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum PayoutMethod: string
{
    use EnumHelpers;

    case Bkash = 'bkash';
    case Nagad = 'nagad';
    case Bank = 'bank';
}
