<?php

namespace App\Http\Requests;

use App\Models\WantedRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** F3: what a student is looking for. Category and maximum price are optional. */
class StoreWantedRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', WantedRequest::class) ?? false;
    }

    /** The maximum price may be typed with thousands commas ("1,500"). */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('max_price'))) {
            $this->merge(['max_price' => str_replace([',', ' '], '', $this->input('max_price'))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'keywords' => ['required', 'string', 'min:2', 'max:200'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'max_price' => ['nullable', 'numeric', 'decimal:0,2', 'min:1', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'keywords.required' => 'Say what you are looking for.',
            'keywords.min' => 'Use at least 2 characters.',
            'keywords.max' => 'Keep it under 200 characters.',
            'category_id.*' => 'Choose a category from the list.',
            'max_price.numeric' => 'Enter an amount in Taka, like 1500.',
            'max_price.decimal' => 'Use at most two decimals (poisha).',
            'max_price.min' => 'The maximum price must be at least Tk 1.',
            'max_price.max' => 'Keep it at or under Tk 1,000,000.',
        ];
    }
}
