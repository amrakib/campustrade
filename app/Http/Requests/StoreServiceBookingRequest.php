<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/**
 * F13: which session the student picked. The form sends one value, "slot id:date"
 * (for example "12:2026-12-14"). Whether it is still free is checked in ServiceBookingService.
 */
class StoreServiceBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'session' => ['required', 'string', 'regex:/^\d{1,18}:\d{4}-\d{2}-\d{2}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'session.required' => 'Pick a session first.',
            'session.regex' => 'Pick a session from the list.',
        ];
    }

    public function slotId(): int
    {
        return (int) explode(':', $this->validated('session'))[0];
    }

    public function sessionDate(): ?Carbon
    {
        $date = explode(':', $this->validated('session'))[1];

        return Carbon::canBeCreatedFromFormat($date, 'Y-m-d') ? Carbon::createFromFormat('Y-m-d', $date)->startOfDay() : null;
    }
}
