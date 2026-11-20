<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ReportReason: string
{
    use EnumHelpers;

    case Scam = 'scam';
    case Prohibited = 'prohibited';
    case Offensive = 'offensive';
    case Spam = 'spam';
    case Other = 'other';
}
