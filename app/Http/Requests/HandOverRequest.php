<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** F10: the buyer's 6-digit handover code, as the seller types it. Whether it matches is OrderService's call. */
class HandOverRequest extends FormRequest
{
    /** Only the two parties get this far (strangers get 403, as for every order action). */
    public function authorize(): bool
    {
        return $this->user()?->can('view', $this->route('order')) ?? false;
    }

    /** People read codes out in pairs or threes ("123 456"); spaces and dashes don't matter. */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => preg_replace('/[\s-]+/', '', $this->input('code'))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['code' => ['required', 'digits:6']];
    }

    public function messages(): array
    {
        return [
            'code.required' => "Enter the buyer's 6-digit code.",
            'code.digits' => 'The code is 6 digits, like 482 913.',
        ];
    }
}
