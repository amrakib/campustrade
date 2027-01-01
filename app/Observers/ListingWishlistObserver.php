<?php

namespace App\Observers;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Models\Listing;
use App\Services\WishlistService;

/**
 * F14: watches every saved Listing for the two events a wishlist cares about, wherever in the app
 * they happen on a Listing model: a lower price, and a sale the seller marks. (A sale through checkout updates many
 * rows at once, which fires no model events, so PaymentCallbackService announces those itself.)
 * Registered in AppServiceProvider::boot().
 */
class ListingWishlistObserver
{
    public function __construct(private readonly WishlistService $wishlist) {}

    public function updated(Listing $listing): void
    {
        if ($listing->wasChanged('status') && $listing->status === ListingStatus::Sold) {
            $this->wishlist->announceSold($listing);

            return;
        }

        // Rentals are priced per day; sales and services by `price`.
        $column = $listing->type === ListingType::Rent ? 'daily_rate' : 'price';

        // Only a listing that is still for sale can have a price worth announcing.
        if (! $listing->wasChanged($column) || ! in_array($listing->status, [ListingStatus::Active, ListingStatus::Reserved], true)) {
            return;
        }

        $old = $listing->getOriginal($column);
        $new = $listing->getAttribute($column);

        if ($old !== null && $new !== null && $this->poisha($new) < $this->poisha($old)) {
            $this->wishlist->announcePriceDrop($listing, $old, $new);
        }
    }

    /** Whole poisha (1/100 Taka), so the comparison never depends on float rounding. */
    private function poisha(string|int|float $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }
}
