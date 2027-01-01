<?php

namespace App\Http\Requests;

use App\Models\ServiceSlot;
use Illuminate\Foundation\Http\FormRequest;

/** F13: one weekly slot: a weekday and a start and end time. Clashes are checked in ServiceSlotService. */
class StoreServiceSlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', [ServiceSlot::class, $this->route('listing')]) ?? false;
    }

    public function rules(): array
    {
        return [
            'day_of_week' => ['required', 'integer', 'between:0,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ];
    }

    public function messages(): array
    {
        return [
            'end_time.after' => 'The slot must end after it starts.',
        ];
    }
}
