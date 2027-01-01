<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * F14 Wishlist and price alerts: save listings, and tell the students who saved one when its
 * price drops (showing the old and the new price) or when it is sold. The alerts are in-app
 * notifications (F17); no email, so a busy listing never floods anybody's inbox.
 */
class WishlistService
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function isSaved(User $user, Listing $listing): bool
    {
        return Wishlist::query()->where('user_id', $user->id)->where('listing_id', $listing->id)->exists();
    }

    /** The student's saved listings, the most recently saved first. */
    public function savedBy(User $user): Builder
    {
        return Listing::query()
            ->select('listings.*')
            ->join('wishlists', 'wishlists.listing_id', '=', 'listings.id')
            ->where('wishlists.user_id', $user->id)
            ->with('images')
            ->orderByDesc('wishlists.id');
    }

    /** Save a listing. Returns false when it was already saved (saving twice is harmless). */
    public function save(User $user, Listing $listing): bool
    {
        if ($this->isSaved($user, $listing)) {
            return false;
        }

        try {
            // The inner transaction is a savepoint when one is already open, so a lost race
            // (the unique index refuses the second row) does not poison the outer transaction.
            DB::transaction(fn () => (new Wishlist)->forceFill(['user_id' => $user->id, 'listing_id' => $listing->id])->save());
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        return true;
    }

    public function remove(User $user, Listing $listing): void
    {
        Wishlist::query()->where('user_id', $user->id)->where('listing_id', $listing->id)->delete();
    }

    /** A saved listing got cheaper: tell everyone who saved it, with the old and the new price. */
    public function announcePriceDrop(Listing $listing, string|int|float $oldPrice, string|int|float $newPrice): void
    {
        $old = CartSummary::moneyFromDecimal($oldPrice);
        $new = CartSummary::moneyFromDecimal($newPrice);

        $this->tell($listing, 'Price drop on your wishlist',
            "{$listing->title} dropped from {$old} to {$new}.");
    }

    /** A saved listing was sold: tell everyone who saved it, except the student who bought it. */
    public function announceSold(Listing $listing, ?int $buyerId = null): void
    {
        $this->tell($listing, 'A saved item was sold', "{$listing->title} was sold.", $buyerId);
    }

    /** Once the change is saved for good: an alert must never come from a sale that was rolled back. */
    private function tell(Listing $listing, string $title, string $body, ?int $exceptId = null): void
    {
        DB::afterCommit(fn () => $this->watchers($listing)
            ->reject(fn (User $user) => $user->id === $exceptId)
            ->each(fn (User $user) => $this->notifications->notify($user, 'price_drop', $title, $body, route('listings.show', $listing))));
    }

    /** @return Collection<int, User> */
    private function watchers(Listing $listing): Collection
    {
        return User::query()
            ->whereIn('id', Wishlist::query()->where('listing_id', $listing->id)->select('user_id'))
            ->where('id', '!=', $listing->user_id)
            ->get();
    }
}
