<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/** F10: where and when to meet. Whether this person may propose now is the policy's call. */
class ProposeMeetupRequest extends FormRequest
{
    /** Only the two parties get this far (strangers get 403, as for every order action). */
    public function authorize(): bool
    {
        return $this->user()?->can('view', $this->route('order')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'location' => ['required', 'string', 'min:3', 'max:150'],
            'scheduled_at' => ['required', 'date', 'after:now', 'before:'.now()->addDays(config('campustrade.meetup_max_days'))->toDateTimeString()],
        ];
    }

    public function messages(): array
    {
        return [
            'location.required' => 'Say where to meet, like "Library entrance".',
            'location.min' => 'Say where to meet, like "Library entrance".',
            'location.max' => 'Keep the place under 150 characters.',
            'scheduled_at.required' => 'Pick a day and time.',
            'scheduled_at.after' => 'Pick a time that is still to come.',
            'scheduled_at.before' => 'Pick a time within the next '.config('campustrade.meetup_max_days').' days.',
            'scheduled_at.date' => 'Pick a day and time.',
        ];
    }

    public function scheduledAt(): Carbon
    {
        return Carbon::parse($this->validated('scheduled_at'));
    }
}
