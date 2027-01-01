<?php

namespace App\Http\Requests;

use App\Enums\ReportReason;
use App\Services\ReportService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** F19: what is reported, why, and (for "other") a short explanation. */
class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(ReportService::TARGETS))],
            'id' => ['required', 'integer', 'min:1'],
            'reason' => ['required', Rule::enum(ReportReason::class)],
            'details' => ['nullable', 'string', 'max:500', 'required_if:reason,other'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reason.required' => 'Pick the reason that fits best.',
            'details.required_if' => 'Tell us a little about the problem.',
            'details.max' => 'Keep it under 500 characters.',
        ];
    }
}
