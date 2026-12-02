<?php

namespace App\Services\Payments;

use App\Exceptions\PaymentGatewayError;
use App\Models\Payment;
use App\Models\User;

/** Local stand-in for development and demos: a fake pay page and a validation that trusts our own payments. */
class FakeGateway implements PaymentGateway
{
    public function start(Payment $payment, User $buyer): string
    {
        return route('payments.fake', $payment->tran_id);
    }

    /** Our own test page posts these; the fake driver is refused in production. */
    public function isGenuineCallback(array $payload): bool
    {
        return true;
    }

    public function validate(string $valId): array
    {
        $payment = Payment::where('tran_id', substr($valId, strlen('FAKE-')))->first()
            ?? throw new PaymentGatewayError('Unknown fake transaction.');

        return [
            'status' => 'VALID',
            'tran_id' => $payment->tran_id,
            'amount' => $payment->amount,
            'currency' => 'BDT',
            'raw' => ['val_id' => $valId, 'fake' => true],
        ];
    }
}
