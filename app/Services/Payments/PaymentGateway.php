<?php

namespace App\Services\Payments;

use App\Models\Payment;
use App\Models\User;

interface PaymentGateway
{
    /** Open a payment session and return the URL to send the buyer to. */
    public function start(Payment $payment, User $buyer): string;

    /**
     * Ask the gateway whether a payment is real.
     *
     * @return array{status: string, tran_id: string, amount: string, currency: string, raw: array}
     */
    public function validate(string $valId): array;
}
