<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;

class LandingSearchRequest extends FormRequest
{
    /** On a bad query, go to the clean landing page (never back to the same bad URL). */
    protected $redirectRoute = 'home';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'exists:categories,slug'],
        ];
    }

    public function messages(): array
    {
        return [
            'q.max' => 'Keep your search under 100 characters.',
            'category.exists' => 'That category doesn’t exist. Pick one from the list.',
        ];
    }

    public function terms(): ?string
    {
        $terms = trim((string) $this->validated('q'));

        return $terms === '' ? null : $terms;
    }

    public function category(): ?Category
    {
        $slug = $this->validated('category');

        return $slug ? Category::where('slug', $slug)->first() : null;
    }
}
