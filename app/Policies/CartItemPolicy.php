<?php

namespace App\Policies;

use App\Models\CartItem;
use App\Models\User;

/** F6: a student can only change their own cart. */
class CartItemPolicy
{
    public function delete(User $user, CartItem $cartItem): bool
    {
        return $cartItem->user_id === $user->id;
    }
}
