<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** F19: an admin's decision on a report. Anything but "dismiss" needs a note: the student is shown it. */
class ResolveReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['dismiss', 'warn', 'remove_listing', 'suspend'])],
            'note' => ['nullable', 'required_unless:action,dismiss', 'string', 'min:5', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['note.required_unless' => 'Write a short note: the student will see it.', 'note.min' => 'Write a short note: the student will see it.'];
    }
}
