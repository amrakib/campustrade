<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** F18: a rating from 1 to 5 and an optional short comment. Who may review is decided by OrderPolicy::review. */
class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'rating.required' => 'Choose a rating from 1 to 5 stars.',
            'rating.between' => 'Choose a rating from 1 to 5 stars.',
            'comment.max' => 'Keep your comment under 500 characters.',
        ];
    }
}
