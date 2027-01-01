<?php

namespace App\Policies;

use App\Enums\ListingType;
use App\Models\Listing;
use App\Models\ServiceSlot;
use App\Models\User;

/** F13: only the provider (the service listing's owner) publishes or removes its weekly slots. */
class ServiceSlotPolicy
{
    /** Called as Gate::authorize('create', [ServiceSlot::class, $listing]). */
    public function create(User $user, Listing $listing): bool
    {
        return $listing->isOwnedBy($user)
            && $listing->type === ListingType::Service
            && ! $user->isSuspended();
    }

    public function delete(User $user, ServiceSlot $slot): bool
    {
        return $slot->listing->isOwnedBy($user);
    }
}
