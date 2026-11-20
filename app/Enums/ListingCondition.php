<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ListingCondition: string
{
    use EnumHelpers;

    case New = 'new';
    case LikeNew = 'like_new';
    case Good = 'good';
    case Fair = 'fair';
    case Poor = 'poor';
}
