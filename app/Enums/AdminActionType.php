<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum AdminActionType: string
{
    use EnumHelpers;

    case Dismiss = 'dismiss';
    case Warn = 'warn';
    case RemoveListing = 'remove_listing';
    case Suspend = 'suspend';
    case Unsuspend = 'unsuspend';
    case ApprovePayout = 'approve_payout';
    case RejectPayout = 'reject_payout';
}
