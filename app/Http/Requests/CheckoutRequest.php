<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'listing_ids' => ['required', 'array', 'min:1'],
            'listing_ids.*' => ['required', 'integer', 'distinct'],
            'expected_total' => ['required', 'integer', 'min:1'],
            'coupon_code' => ['nullable', 'string', 'max:40'], // F15
        ];
    }

    public function messages(): array
    {
        return [
            'listing_ids.required' => 'Pick at least one item to pay for.',
            'expected_total.*' => 'The total is missing. Open the checkout page again.',
        ];
    }
}
