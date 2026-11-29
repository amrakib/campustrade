<?php

namespace App\Policies;

use App\Enums\WantedRequestStatus;
use App\Models\User;
use App\Models\WantedRequest;

/** F3: students post wanted requests; only the owner closes one, while it is open. */
class WantedRequestPolicy
{
    public function create(User $user): bool
    {
        return ! $user->isAdmin() && ! $user->isSuspended();
    }

    public function close(User $user, WantedRequest $wanted): bool
    {
        return $wanted->user_id === $user->id && $wanted->status === WantedRequestStatus::Open;
    }
}
