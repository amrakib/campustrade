<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** F11: the two dates of a booking. Whether they are free is checked in RentalBookingService. */
class StoreRentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $max = (int) config('campustrade.rental_max_days');

        return [
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => [
                'required', 'date_format:Y-m-d', 'after_or_equal:start_date',
                // Inclusive days: a 30-day limit means the end is at most 29 days after the start.
                function (string $attribute, mixed $value, \Closure $fail) use ($max) {
                    $start = strtotime((string) $this->input('start_date'));
                    $end = strtotime((string) $value);
                    if ($start && $end && ($end - $start) / 86400 + 1 > $max) {
                        $fail("A rental can be at most {$max} days long.");
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'start_date.after_or_equal' => 'The rental cannot start in the past.',
            'end_date.after_or_equal' => 'The return date cannot be before the start date.',
        ];
    }
}
