<?php

namespace App\Policies;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\User;

/**
 * F1: only the seller changes a listing, and only while nobody is paying for it.
 * Reserved (checkout in progress) and sold listings are frozen; removed ones belong to moderation (F19).
 * Suspended students may still take a listing down, but not post, edit or relist (F19 acceptance).
 */
class ListingPolicy
{
    /** Statuses everyone can see; the rest are visible to their owner only. */
    private const PUBLIC = [ListingStatus::Active, ListingStatus::Reserved, ListingStatus::Sold];

    /** Statuses in which the owner may still edit or delete. */
    private const EDITABLE = [ListingStatus::Active, ListingStatus::Withdrawn, ListingStatus::Expired];

    public function view(?User $user, Listing $listing): bool
    {
        return in_array($listing->status, self::PUBLIC, true)
            || ($user !== null && $listing->isOwnedBy($user));
    }

    public function create(User $user): bool
    {
        return ! $user->isAdmin() && ! $user->isSuspended();
    }

    public function update(User $user, Listing $listing): bool
    {
        return $this->ownsActively($user, $listing) && in_array($listing->status, self::EDITABLE, true);
    }

    public function withdraw(User $user, Listing $listing): bool
    {
        return $listing->isOwnedBy($user) && $listing->status === ListingStatus::Active;
    }

    public function republish(User $user, Listing $listing): bool
    {
        return $this->ownsActively($user, $listing) && $listing->status === ListingStatus::Withdrawn;
    }

    /** F4: an expired listing, or an active one in its last few days, gets another full lifetime. */
    public function renew(User $user, Listing $listing): bool
    {
        return $this->ownsActively($user, $listing)
            && ($listing->status === ListingStatus::Expired || $listing->expiresSoon());
    }

    public function markSold(User $user, Listing $listing): bool
    {
        return $listing->isOwnedBy($user) && $listing->status === ListingStatus::Active;
    }

    /** Order and rental history is checked by ListingService, which can explain the refusal. */
    public function delete(User $user, Listing $listing): bool
    {
        return $listing->isOwnedBy($user) && in_array($listing->status, self::EDITABLE, true);
    }

    private function ownsActively(User $user, Listing $listing): bool
    {
        return $listing->isOwnedBy($user) && ! $user->isSuspended();
    }
}
