<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ReportStatus: string
{
    use EnumHelpers;

    case Open = 'open';
    case Dismissed = 'dismissed';
    case Actioned = 'actioned';
}
