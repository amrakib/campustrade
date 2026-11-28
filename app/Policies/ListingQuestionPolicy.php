<?php

namespace App\Policies;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\ListingQuestion;
use App\Models\User;

/** F21: students ask on listings that are on sale; only the seller answers; the asker or the seller deletes. */
class ListingQuestionPolicy
{
    public function ask(User $user, Listing $listing): bool
    {
        return $listing->status === ListingStatus::Active
            && ! $listing->isOwnedBy($user)
            && ! $user->isAdmin()
            && ! $user->isSuspended();
    }

    public function answer(User $user, ListingQuestion $question): bool
    {
        return $question->listing->isOwnedBy($user) && ! $user->isSuspended();
    }

    public function delete(User $user, ListingQuestion $question): bool
    {
        return $question->asker_id === $user->id || $question->listing->isOwnedBy($user);
    }
}
