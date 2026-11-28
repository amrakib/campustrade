<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** F21: the seller's answer to a question. Who may answer is the policy's call. */
class AnswerQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'answer' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'answer.required' => 'Write your answer first.',
            'answer.max' => 'Keep it under 1000 characters.',
        ];
    }
}
