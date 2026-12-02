<?php

use App\Exceptions\PaymentGatewayError;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payments\FakeGateway;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\SslcommerzGateway;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/* F7: the payment gateway drivers. Nothing here contacts SSLCommerz. */

beforeEach(function () {
    config([
        'services.sslcommerz.store_id' => 'teststore',
        'services.sslcommerz.store_password' => 'testpass',
        'services.sslcommerz.base_url' => 'https://sandbox.sslcommerz.com',
    ]);
    Http::preventStrayRequests();
});

it('sslcommerz start posts the session request and returns the gateway URL', function () {
    Http::fake(['*/gwprocess/v4/api.php' => Http::response(['status' => 'SUCCESS', 'GatewayPageURL' => 'https://sandbox.sslcommerz.com/pay/abc'])]);
    $buyer = User::factory()->create();
    $payment = Payment::factory()->create(['user_id' => $buyer->id, 'subtotal' => 1800, 'amount' => 1800]);

    $url = (new SslcommerzGateway)->start($payment, $buyer);

    expect($url)->toBe('https://sandbox.sslcommerz.com/pay/abc');
    Http::assertSent(fn (Request $r) => $r['store_id'] === 'teststore'
        && $r['total_amount'] == '1800.00'
        && $r['currency'] === 'BDT'
        && $r['tran_id'] === $payment->tran_id
        && $r['success_url'] === route('payments.success')
        && $r['fail_url'] === route('payments.fail')
        && $r['cancel_url'] === route('payments.cancel')
        && $r['ipn_url'] === route('payments.ipn')
        && $r['cus_email'] === $buyer->email
        && $r['cus_phone'] === '01700000000'
        && $r['shipping_method'] === 'NO');
});

it('sslcommerz start throws on a failed session', function () {
    Http::fake(['*/gwprocess/v4/api.php' => Http::response(['status' => 'FAILED', 'failedreason' => 'Store Credential Error'])]);
    $buyer = User::factory()->create();
    $payment = Payment::factory()->create(['user_id' => $buyer->id]);

    (new SslcommerzGateway)->start($payment, $buyer);
})->throws(PaymentGatewayError::class, 'Store Credential Error');

it('sslcommerz validate normalises the validation response', function () {
    $body = ['status' => 'VALID', 'tran_id' => 'CT1', 'amount' => '1800.00', 'currency' => 'BDT', 'bank_tran_id' => 'X9'];
    Http::fake(['*/validator/api/validationserverAPI.php*' => Http::response($body)]);

    $result = (new SslcommerzGateway)->validate('VAL123');

    expect($result)->toBe([
        'status' => 'VALID', 'tran_id' => 'CT1', 'amount' => '1800.00', 'currency' => 'BDT', 'raw' => $body,
    ]);
    Http::assertSent(fn (Request $r) => $r['val_id'] === 'VAL123'
        && $r['store_id'] === 'teststore'
        && $r['store_passwd'] === 'testpass'
        && $r['format'] === 'json');
});

it('sslcommerz validate throws on an HTTP error', function () {
    Http::fake(['*' => Http::response('nope', 500)]);

    (new SslcommerzGateway)->validate('VAL123');
})->throws(PaymentGatewayError::class);

it('fake gateway returns the local payment page and validates its own payments', function () {
    $payment = Payment::factory()->create(['subtotal' => 750, 'amount' => 750]);
    $gateway = new FakeGateway;

    expect($gateway->start($payment, $payment->user))->toBe(route('payments.fake', $payment->tran_id));

    $result = $gateway->validate('FAKE-'.$payment->tran_id);
    expect($result['status'])->toBe('VALID')
        ->and($result['tran_id'])->toBe($payment->tran_id)
        ->and($result['amount'])->toBe('750.00')
        ->and($result['currency'])->toBe('BDT');
});

it('the container resolves the driver from config', function () {
    config(['services.sslcommerz.driver' => 'fake']);
    expect(app(PaymentGateway::class))->toBeInstanceOf(FakeGateway::class);

    app()->forgetInstance(PaymentGateway::class);
    config(['services.sslcommerz.driver' => 'sslcommerz']);
    expect(app(PaymentGateway::class))->toBeInstanceOf(SslcommerzGateway::class);
});

it('an unknown driver fails loudly instead of falling back to the fake', function () {
    config(['services.sslcommerz.driver' => 'sslcomerz']);

    app(PaymentGateway::class);
})->throws(InvalidArgumentException::class, 'Unknown payment gateway driver [sslcomerz].');

it('fake gateway refuses an unknown transaction with a gateway error', function () {
    (new FakeGateway)->validate('FAKE-missing');
})->throws(PaymentGatewayError::class);

it('accepts a callback signed with our store password', function () {
    $payload = sslcommerzSigned(['tran_id' => 'CT01ABC', 'status' => 'FAILED', 'amount' => '1800.00']);

    expect((new SslcommerzGateway)->isGenuineCallback($payload))->toBeTrue();
});

it('refuses a callback that is unsigned, tampered, signed with another password, or does not sign its tran_id', function (array $payload) {
    expect((new SslcommerzGateway)->isGenuineCallback($payload))->toBeFalse();
})->with([
    'unsigned' => [['tran_id' => 'CT01ABC', 'status' => 'FAILED']],
    'tampered' => [[...sslcommerzSigned(['tran_id' => 'CT01ABC', 'status' => 'FAILED']), 'tran_id' => 'CT01XYZ']],
    'other password' => [sslcommerzSigned(['tran_id' => 'CT01ABC', 'status' => 'FAILED'], 'wrong')],
    'tran_id not signed' => [[...sslcommerzSigned(['status' => 'FAILED']), 'tran_id' => 'CT01ABC']],
]);

it('the fake gateway trusts its own test page', function () {
    expect((new FakeGateway)->isGenuineCallback(['tran_id' => 'CT01ABC']))->toBeTrue();
});
