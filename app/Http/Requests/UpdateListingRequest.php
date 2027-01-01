<?php

namespace App\Http\Requests;

use App\Enums\ListingType;
use App\Models\Listing;
use Illuminate\Validation\Validator;

/**
 * F1: saving changes to your own listing. Whether its status still allows edits is
 * checked by ListingService on the locked row, so a stale page gets a friendly message.
 */
class UpdateListingRequest extends ListingRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->listing()->isOwnedBy($this->user());
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...$this->detailRules(),
            'photos' => ['nullable', 'array', 'max:'.config('campustrade.max_listing_images')],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['integer'],
        ];
    }

    /** Kept photos plus new ones must come to 1–5. */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->has('photos')) {
                return;
            }

            $removing = $this->listing()->images()->whereKey($this->removeImageIds())->count();
            $total = $this->listing()->images()->count() - $removing + count($this->file('photos', []));

            if ($total < 1) {
                $validator->errors()->add('photos', 'Keep at least one photo.');
            } elseif ($total > config('campustrade.max_listing_images')) {
                $validator->errors()->add('photos', 'A listing can have up to '.config('campustrade.max_listing_images').' photos.');
            }
        }];
    }

    /** @return list<int> */
    public function removeImageIds(): array
    {
        return array_map('intval', (array) $this->input('remove_photos', []));
    }

    protected function listingType(): ?ListingType
    {
        return $this->listing()->type;
    }

    private function listing(): Listing
    {
        return $this->route('listing');
    }
}
