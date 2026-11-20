<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum PaymentPurpose: string
{
    use EnumHelpers;

    case Checkout = 'checkout';
    case Rental = 'rental';
    case Service = 'service';
}
