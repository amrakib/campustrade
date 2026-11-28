<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** F21: a question on a listing. Who may ask is the policy's call. */
class AskQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /** On a validation error, land back on the questions section, not the top of the listing. */
    protected function getRedirectUrl(): string
    {
        return parent::getRedirectUrl().'#questions';
    }

    public function messages(): array
    {
        return [
            'body.required' => 'Write your question first.',
            'body.min' => 'Write at least 3 characters.',
            'body.max' => 'Keep it under 500 characters.',
        ];
    }
}
