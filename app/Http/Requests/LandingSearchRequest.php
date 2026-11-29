<?php

namespace App\Http\Requests;

use App\Enums\ListingCondition;
use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** The landing board's search, filters (F2), sort and page size, all kept in the query string. */
class LandingSearchRequest extends FormRequest
{
    /** On a bad query, go to the clean landing page (never back to the same bad URL). */
    protected $redirectRoute = 'home';

    /** Listings per page the board offers; the first is the default. */
    public const PER_PAGE_OPTIONS = [8, 16, 24];

    /** F2 sort orders; the first is the default. */
    public const SORTS = ['newest' => 'Newest', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low'];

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
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'condition' => ['nullable', Rule::enum(ListingCondition::class)],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
            'campus' => ['nullable', 'in:mine'],
        ];
    }

    public function messages(): array
    {
        return [
            'q.max' => 'Keep your search under 100 characters.',
            'category.exists' => 'That category doesn’t exist. Pick one from the list.',
            'per_page.in' => 'Choose 8, 16 or 24 listings per page.',
            'min_price.*' => 'Enter the lowest price as a number of Taka, like 500.',
            'max_price.*' => 'Enter the highest price as a number of Taka, like 2000.',
            'condition.*' => 'Pick a condition from the list.',
            'sort.*' => 'Pick a sort order from the list.',
            'campus.*' => 'Choose your campus or all campuses.',
        ];
    }

    /** F2 acceptance: a lowest price above the highest is an error, not an empty board. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $min = $this->input('min_price');
            $max = $this->input('max_price');
            if (is_numeric($min) && is_numeric($max) && $min > $max) {
                $validator->errors()->add('max_price', 'The highest price must be at least the lowest.');
            }
        }];
    }

    /** Amounts may arrive with thousands commas ("1,200"). */
    protected function prepareForValidation(): void
    {
        foreach (['min_price', 'max_price'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => str_replace([',', ' '], '', $this->input($field))]);
            }
        }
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

    public function minPrice(): ?string
    {
        return $this->filled('min_price') ? (string) $this->validated('min_price') : null;
    }

    public function maxPrice(): ?string
    {
        return $this->filled('max_price') ? (string) $this->validated('max_price') : null;
    }

    public function condition(): ?ListingCondition
    {
        return ListingCondition::tryFrom((string) $this->validated('condition'));
    }

    public function sort(): string
    {
        return $this->validated('sort') ?? array_key_first(self::SORTS);
    }

    /** How many filters are on (a price range counts once), for the phone's Filters badge. */
    public function activeFilterCount(): int
    {
        return (int) ($this->minPrice() !== null || $this->maxPrice() !== null)
            + (int) ($this->condition() !== null)
            + (int) ($this->sort() !== array_key_first(self::SORTS));
    }

    /** @return list<array{value: string, label: string}> the condition picker's options, "Any" first */
    public static function conditionOptions(): array
    {
        return self::pickerOptions(['' => 'Any'] + ListingCondition::options());
    }

    /** @return list<array{value: string, label: string}> the sort picker's options, the default first */
    public static function sortOptions(): array
    {
        return self::pickerOptions(self::SORTS);
    }

    /** @param  array<string, string>  $labels  value => label */
    private static function pickerOptions(array $labels): array
    {
        return array_map(fn ($value, $label) => ['value' => (string) $value, 'label' => $label], array_keys($labels), $labels);
    }

    /** The campus to narrow to. Guests and admins have no campus, so they always see every campus. */
    public function campus(): ?string
    {
        return $this->validated('campus') === 'mine' ? $this->user()?->campus : null;
    }

    /**
     * The board's current query without default values, so every board link can keep the
     * active search and filters and change just one thing.
     *
     * @return array<string, string|int>
     */
    public function boardQuery(): array
    {
        return array_filter([
            'q' => $this->terms(),
            'category' => $this->validated('category'),
            'min_price' => $this->minPrice(),
            'max_price' => $this->maxPrice(),
            'condition' => $this->condition()?->value,
            'sort' => $this->sort() === array_key_first(self::SORTS) ? null : $this->sort(),
            'campus' => $this->campus() ? 'mine' : null,
            'per_page' => $this->perPage() === self::PER_PAGE_OPTIONS[0] ? null : $this->perPage(),
        ], fn ($value) => $value !== null);
    }
}
