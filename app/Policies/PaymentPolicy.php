<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

/** F7: only the payer can see a payment. */
class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        return $payment->user_id === $user->id;
    }
}
