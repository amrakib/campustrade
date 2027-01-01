<?php

namespace App\Http\Requests;

use App\Enums\ListingCondition;
use App\Enums\ListingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * F1: the listing details shared by posting and editing. Which money fields and whether a
 * condition and pickup spot are required depends on the listing type.
 */
abstract class ListingRequest extends FormRequest
{
    public const MAX_PHOTO_KB = 2048;

    /** The type the details are for: chosen when posting, fixed when editing. */
    abstract protected function listingType(): ?ListingType;

    /** @return array<string, mixed> */
    protected function detailRules(): array
    {
        $type = $this->listingType();
        $isItem = $type !== ListingType::Service;
        $money = ['nullable', 'numeric', 'decimal:0,2', 'max:1000000'];

        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'condition' => [Rule::requiredIf($isItem), 'nullable', Rule::enum(ListingCondition::class)],
            'price' => [Rule::requiredIf($type !== ListingType::Rent), ...$money, 'min:1'],
            'daily_rate' => [Rule::requiredIf($type === ListingType::Rent), ...$money, 'min:1'],
            'deposit_amount' => [Rule::requiredIf($type === ListingType::Rent), ...$money, 'min:0'],
            'pickup_location' => [Rule::requiredIf($isItem), 'nullable', 'string', 'max:120'],
            'photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_PHOTO_KB],
            // Photo order and framing: "e{id}" is a kept photo, "n{i}" the i-th new upload; x/y are object-position percentages.
            'layout' => ['nullable', 'array', 'max:'.config('campustrade.max_listing_images')],
            'layout.*.ref' => ['required', 'string', 'regex:/^[en]\d{1,9}$/'],
            'layout.*.x' => ['required', 'integer', 'between:0,100'],
            'layout.*.y' => ['required', 'integer', 'between:0,100'],
            'layout.*.z' => ['nullable', 'integer', 'between:100,300'],
        ];
    }

    /** Amounts may be typed with thousands commas ("1,200"); validate and store the plain number. */
    protected function prepareForValidation(): void
    {
        $this->merge(collect(['price', 'daily_rate', 'deposit_amount'])
            ->filter(fn (string $field) => is_string($this->input($field)))
            ->mapWithKeys(fn (string $field) => [$field => str_replace([',', ' '], '', $this->input($field))])
            ->all());
    }

    /**
     * The photo order and framing the seller chose, first photo = cover.
     *
     * @return list<array{ref: string, x: int, y: int, z: int}>
     */
    public function photoLayout(): array
    {
        return array_map(
            fn (array $slot) => ['ref' => (string) $slot['ref'], 'x' => (int) $slot['x'], 'y' => (int) $slot['y'], 'z' => (int) ($slot['z'] ?? 100)],
            array_values($this->validated('layout') ?? []),
        );
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'type.required' => 'Choose what kind of listing this is.',
            'type.enum' => 'Choose what kind of listing this is.',
            'category_id.required' => 'Choose a category.',
            'category_id.integer' => 'Choose a category.',
            'category_id.exists' => 'Choose a category.',
            'title.required' => 'Give your listing a title.',
            'title.min' => 'Make the title at least 3 characters.',
            'title.max' => 'Keep the title under 120 characters.',
            'description.required' => 'Describe what you are offering.',
            'description.min' => 'Add a little more detail (at least 10 characters).',
            'description.max' => 'Keep the description under 2,000 characters.',
            'condition.required' => 'Choose the condition.',
            'condition.enum' => 'Choose the condition.',
            'price.required' => 'Enter a price.',
            'daily_rate.required' => 'Enter a daily rate.',
            'deposit_amount.required' => 'Enter a deposit.',
            ...$this->moneyMessages('price'),
            ...$this->moneyMessages('daily_rate'),
            ...$this->moneyMessages('deposit_amount'),
            'price.min' => 'The price must be at least Tk 1.',
            'daily_rate.min' => 'The daily rate must be at least Tk 1.',
            'deposit_amount.min' => "The deposit can't be negative.",
            'pickup_location.required' => 'Say where on campus you can meet.',
            'pickup_location.max' => 'Keep the pickup spot under 120 characters.',
            'photos.required' => 'Add at least one photo.',
            'photos.min' => 'Add at least one photo.',
            'photos.max' => 'A listing can have up to '.config('campustrade.max_listing_images').' photos.',
            'photos.*.file' => 'Photos must be JPG, PNG or WebP images.',
            'photos.*.image' => 'Photos must be JPG, PNG or WebP images.',
            'photos.*.mimes' => 'Photos must be JPG, PNG or WebP images.',
            'photos.*.max' => 'Each photo must be 2 MB or smaller.',
            'photos.*.uploaded' => 'Each photo must be 2 MB or smaller.',
            'layout.*.x.between' => 'Keep the framing inside the photo.',
            'layout.*.y.between' => 'Keep the framing inside the photo.',
            'layout.*.z.between' => 'Zoom between 100% and 300%.',
        ];
    }

    /** @return array<string, string> */
    private function moneyMessages(string $field): array
    {
        return [
            "$field.numeric" => 'Enter an amount in Taka, like 1200.',
            "$field.decimal" => 'Use at most two decimals (poisha).',
            "$field.max" => 'Keep it at or under Tk 1,000,000.',
        ];
    }

    /** Field names in messages Laravel writes itself. */
    public function attributes(): array
    {
        return ['category_id' => 'category', 'daily_rate' => 'daily rate', 'deposit_amount' => 'deposit', 'pickup_location' => 'pickup spot'];
    }
}
