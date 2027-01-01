<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** F13: how the session ended: it took place, or the student did not turn up. */
class FinishServiceBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'outcome' => ['required', 'in:completed,no_show'],
        ];
    }
}
