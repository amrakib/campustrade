<?php

namespace App\Http\Requests;

use App\Enums\PayoutMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** F20: how much, and where to send it. The amount is checked against the wallet by WalletService. */
class RequestPayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:1000000'],
            'method' => ['required', Rule::enum(PayoutMethod::class)],
            'account_number' => ['required', 'string', 'max:40'],
        ];
    }

    /** bKash and Nagad take a Bangladeshi mobile number; a bank account is letters, digits and dashes. */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['method', 'account_number'])) {
                return;
            }

            $account = trim((string) $this->input('account_number'));
            $mobile = in_array($this->input('method'), ['bkash', 'nagad'], true);
            $valid = $mobile ? preg_match('/^01[3-9]\d{8}$/', $account) : preg_match('/^[A-Za-z0-9\- ]{6,40}$/', $account);

            if (! $valid) {
                $validator->errors()->add('account_number', $mobile
                    ? 'Enter an 11-digit mobile number such as 01712345678.'
                    : 'Enter your bank account number (6 to 40 letters, digits or dashes).');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.required' => 'Enter how much to withdraw.',
            'amount.numeric' => 'Enter the amount in taka, for example 500.',
            'amount.decimal' => 'Use at most two decimal places.',
            'amount.min' => 'The smallest payout is Tk 1.',
            'method.required' => 'Choose where to send the money.',
            'account_number.required' => 'Enter the account number.',
        ];
    }
}
