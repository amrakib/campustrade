<?php

namespace App\Http\Requests;

use App\Services\CartSummary;
use Illuminate\Foundation\Http\FormRequest;

/** F9: the Tk amount of an offer or a counter. Who may make it, and the limits against the price, are the service's call. */
class OfferAmountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** Amounts may arrive with thousands commas ("1,200"), like the board's price filter. */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('amount'))) {
            $this->merge(['amount' => str_replace([',', ' '], '', $this->input('amount'))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000', 'decimal:0,2'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'Enter an amount in Taka.',
            'amount.*' => 'Enter an amount in Taka, like 1,200.',
        ];
    }

    public function amountPoisha(): int
    {
        return CartSummary::poisha($this->validated('amount'));
    }
}
