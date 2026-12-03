<?php

namespace App\Policies;

use App\Enums\ListingStatus;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\User;

/**
 * F16: a student may open a chat on a listing that is still on the board (active, or reserved while someone pays),
 * never on their own listing. Only the buyer and the seller of a thread can read it or write in it.
 */
class ConversationPolicy
{
    public function start(User $user, Listing $listing): bool
    {
        return in_array($listing->status, [ListingStatus::Active, ListingStatus::Reserved], true)
            && ! $listing->isOwnedBy($user)
            && ! $user->isAdmin()
            && ! $user->isSuspended();
    }

    /** Outsiders cannot read the thread. */
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user);
    }

    public function send(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user) && ! $user->isSuspended();
    }
}
