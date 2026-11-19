<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum WalletTransactionType: string
{
    use EnumHelpers;

    case SaleCredit = 'sale_credit';
    case RentalCredit = 'rental_credit';
    case DepositRefund = 'deposit_refund';
    case Payout = 'payout';
    case Adjustment = 'adjustment';
}
