<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum DiscountType: string
{
    use EnumHelpers;

    case Percent = 'percent';
    case Fixed = 'fixed';
}
