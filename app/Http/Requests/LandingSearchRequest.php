<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;

class LandingSearchRequest extends FormRequest
{
    /** On a bad query, go to the clean landing page (never back to the same bad URL). */
    protected $redirectRoute = 'home';

    /** Listings per page the board offers; the first is the default. */
    public const PER_PAGE_OPTIONS = [8, 16, 24];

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
            'per_page' => ['nullable', 'integer', 'in:'.implode(',', self::PER_PAGE_OPTIONS)],
        ];
    }

    public function messages(): array
    {
        return [
            'q.max' => 'Keep your search under 100 characters.',
            'category.exists' => 'That category doesn’t exist. Pick one from the list.',
            'per_page.in' => 'Choose 8, 16 or 24 listings per page.',
        ];
    }

    public function terms(): ?string
    {
        $terms = trim((string) $this->validated('q'));

        return $terms === '' ? null : $terms;
    }

    public function perPage(): int
    {
        return (int) ($this->validated('per_page') ?? self::PER_PAGE_OPTIONS[0]);
    }

    public function category(): ?Category
    {
        $slug = $this->validated('category');

        return $slug ? Category::where('slug', $slug)->first() : null;
    }
}
