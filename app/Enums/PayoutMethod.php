<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum PayoutMethod: string
{
    use EnumHelpers;

    case Bkash = 'bkash';
    case Nagad = 'nagad';
    case Bank = 'bank';

    public function label(): string
    {
        return match ($this) {
            self::Bkash => 'bKash',
            self::Nagad => 'Nagad',
            self::Bank => 'Bank account',
        };
    }
}
