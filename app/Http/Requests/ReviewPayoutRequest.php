<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** F20: an admin approves (note optional) or rejects (note required: the seller is shown it) a payout. */
class ReviewPayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'note' => $this->routeIs('admin.payouts.reject')
                ? ['required', 'string', 'min:3', 'max:300']
                : ['nullable', 'string', 'max:300'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['note.required' => 'Say why: the seller will see it.', 'note.min' => 'Say why: the seller will see it.'];
    }
}
