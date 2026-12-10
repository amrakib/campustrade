<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** F12: what the owner fills in when the item comes back. */
class SettleRentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null; // who may settle is decided by RentalPolicy
    }

    public function rules(): array
    {
        $rental = $this->route('rental');
        $pickedUp = ($rental->picked_up_at ?? $rental->start_date)->toDateString();

        return [
            'returned_on' => ['required', 'date_format:Y-m-d', "after_or_equal:{$pickedUp}", 'before_or_equal:today'],
            'damage_fee' => ['nullable', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            // A damage fee needs a reason the renter can read.
            'damage_notes' => [Rule::requiredIf(fn () => (float) $this->input('damage_fee') > 0), 'nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'returned_on.before_or_equal' => 'The return date cannot be in the future.',
            'returned_on.after_or_equal' => 'The return date cannot be before the item was picked up.',
            'damage_fee.decimal' => 'Enter the damage fee in taka, with at most 2 decimal places.',
            'damage_notes.required' => 'Describe the damage so the renter knows what the fee is for.',
        ];
    }
}
