<?php

namespace App\Services\Payments;

use App\Exceptions\PaymentGatewayError;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class SslcommerzGateway implements PaymentGateway
{
    public function start(Payment $payment, User $buyer): string
    {
        try {
            $response = Http::asForm()->timeout(15)->post(config('services.sslcommerz.base_url').'/gwprocess/v4/api.php', [
                'store_id' => config('services.sslcommerz.store_id'),
                'store_passwd' => config('services.sslcommerz.store_password'),
                'total_amount' => $payment->amount,
                'currency' => 'BDT',
                'tran_id' => $payment->tran_id,
                'success_url' => route('payments.success'),
                'fail_url' => route('payments.fail'),
                'cancel_url' => route('payments.cancel'),
                'ipn_url' => route('payments.ipn'),
                'product_name' => 'CampusTrade order',
                'product_category' => 'general',
                'product_profile' => 'general',
                'shipping_method' => 'NO',
                'cus_name' => $buyer->name,
                'cus_email' => $buyer->email,
                'cus_phone' => '01700000000', // shortcut: placeholder phone, use the user's phone once profiles store it
                'cus_add1' => 'Campus',
                'cus_city' => 'Dhaka',
                'cus_country' => 'Bangladesh',
            ]);
        } catch (ConnectionException $e) {
            throw new PaymentGatewayError('Could not reach the payment gateway.', 0, $e);
        }

        if ($response->failed() || $response->json('status') !== 'SUCCESS' || ! $response->json('GatewayPageURL')) {
            throw new PaymentGatewayError('The payment gateway refused the request: '.($response->json('failedreason') ?? 'unknown error'));
        }

        return $response->json('GatewayPageURL');
    }

    public function validate(string $valId): array
    {
        try {
            $response = Http::timeout(15)->get(config('services.sslcommerz.base_url').'/validator/api/validationserverAPI.php', [
                'val_id' => $valId,
                'store_id' => config('services.sslcommerz.store_id'),
                'store_passwd' => config('services.sslcommerz.store_password'),
                'format' => 'json',
            ]);
        } catch (ConnectionException $e) {
            throw new PaymentGatewayError('Could not reach the payment gateway.', 0, $e);
        }

        if ($response->failed()) {
            throw new PaymentGatewayError('The payment gateway could not validate the payment.');
        }

        return [
            'status' => (string) $response->json('status'),
            'tran_id' => (string) $response->json('tran_id'),
            'amount' => (string) $response->json('amount'),
            'currency' => (string) $response->json('currency'),
            'raw' => $response->json() ?? [],
        ];
    }

    /**
     * SSLCommerz signs every callback: verify_key names the signed fields, and verify_sign is the md5 of
     * those fields plus md5(store password), sorted by name and joined as key=value&… (as in their PHP library).
     * The tran_id must be one of them, so a genuine signature can't be moved onto another payment.
     */
    public function isGenuineCallback(array $payload): bool
    {
        $keys = explode(',', is_string($payload['verify_key'] ?? null) ? $payload['verify_key'] : '');
        if (! is_string($payload['verify_sign'] ?? null) || ! in_array('tran_id', $keys, true)) {
            return false;
        }

        $signed = ['store_passwd' => md5((string) config('services.sslcommerz.store_password'))];
        foreach ($keys as $key) {
            if (is_array($payload[$key] ?? null)) {
                return false;
            }
            $signed[$key] = (string) ($payload[$key] ?? '');
        }
        ksort($signed);

        $pairs = array_map(fn ($key, $value) => "{$key}={$value}", array_keys($signed), $signed);

        return hash_equals(md5(implode('&', $pairs)), $payload['verify_sign']);
    }
}
