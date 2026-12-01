<?php

namespace App\Policies;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Enums\OfferStatus;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\User;

/**
 * F9: a student offers on someone else's active sale listing; the seller answers a pending offer
 * (accept, reject, counter); the buyer answers a counter or withdraws. Nobody acts on an expired offer.
 */
class OfferPolicy
{
    public function view(User $user, Offer $offer): bool
    {
        return $offer->buyer_id === $user->id || $offer->listing->isOwnedBy($user);
    }

    public function make(User $user, Listing $listing): bool
    {
        return $listing->type === ListingType::Sale
            && $listing->status === ListingStatus::Active
            && ! $listing->isOwnedBy($user)
            && ! $user->isAdmin()
            && ! $user->isSuspended();
    }

    /** The seller's turn: accept, reject or counter a pending offer. */
    public function respond(User $user, Offer $offer): bool
    {
        return $offer->listing->isOwnedBy($user)
            && ! $user->isSuspended()
            && $offer->status === OfferStatus::Pending
            && $offer->expires_at->isFuture();
    }

    /** The buyer's turn: accept or decline the seller's counter. */
    public function answerCounter(User $user, Offer $offer): bool
    {
        return $offer->buyer_id === $user->id
            && ! $user->isSuspended()
            && $offer->status === OfferStatus::Countered
            && $offer->expires_at->isFuture();
    }

    public function withdraw(User $user, Offer $offer): bool
    {
        return $offer->buyer_id === $user->id && $offer->isOpen();
    }
}
