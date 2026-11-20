<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** F8: the optional reason given when cancelling an order. Who may cancel is the policy's call. */
class CancelOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.max' => 'Keep the reason under 200 characters.',
        ];
    }
}
