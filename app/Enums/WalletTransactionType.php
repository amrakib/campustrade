<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum WalletTransactionType: string
{
    use EnumHelpers;

    case SaleCredit = 'sale_credit';
    case RentalCredit = 'rental_credit';
    case ServiceCredit = 'service_credit';
    case DepositRefund = 'deposit_refund';
    case Refund = 'refund';           // a buyer, renter or student gets a payment back
    case Payout = 'payout';
    case Adjustment = 'adjustment';
}
