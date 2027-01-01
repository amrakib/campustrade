<?php

namespace App\Http\Requests;

use App\Enums\ListingType;
use App\Models\Listing;
use Illuminate\Validation\Rule;

/** F1: posting a new listing. Needs 1 to 5 photos; the first is the cover. */
class StoreListingRequest extends ListingRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Listing::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ListingType::class)],
            ...$this->detailRules(),
            'photos' => ['required', 'array', 'min:1', 'max:'.config('campustrade.max_listing_images')],
        ];
    }

    protected function listingType(): ?ListingType
    {
        return ListingType::tryFrom((string) $this->input('type'));
    }
}
