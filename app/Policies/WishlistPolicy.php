<?php

namespace App\Policies;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\User;

/** F14: who may save a listing. Removing a saved listing needs no policy: a student only ever touches their own rows. */
class WishlistPolicy
{
    /** Called as Gate::authorize('create', [Wishlist::class, $listing]). */
    public function create(User $user, Listing $listing): bool
    {
        return ! $listing->isOwnedBy($user)
            && ! $user->isSuspended()
            && in_array($listing->status, [ListingStatus::Active, ListingStatus::Reserved], true);
    }
}
