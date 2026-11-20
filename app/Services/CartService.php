<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Exceptions\CartRefusal;
use App\Models\CartItem;
use App\Models\Listing;
use App\Models\User;

/** F6 Shopping Cart: the rules for what may go in a cart, and the totals. */
class CartService
{
    /**
     * Add a listing to the student's cart. Adding an item that is already there
     * returns the existing row (a double click is harmless).
     *
     * @throws CartRefusal
     */
    public function add(User $user, Listing $listing): CartItem
    {
        if ($user->isSuspended()) {
            throw CartRefusal::suspended();
        }

        if ($listing->type !== ListingType::Sale) {
            throw CartRefusal::notForSale();
        }

        if ($listing->isOwnedBy($user)) {
            throw CartRefusal::ownListing();
        }

        if ($listing->status !== ListingStatus::Active) {
            throw CartRefusal::unavailable($listing->status);
        }

        return $user->cartItems()->firstOrCreate(['listing_id' => $listing->id]);
    }

    public function remove(CartItem $item): void
    {
        $item->delete();
    }

    public function count(User $user): int
    {
        return CartItem::query()->where('user_id', $user->id)->count();
    }

    /** The cart grouped by seller, with totals over the items that can still be bought. */
    public function summary(User $user): CartSummary
    {
        $items = CartItem::query()
            ->where('user_id', $user->id)
            ->with(['listing.seller', 'listing.images', 'listing.category'])
            ->oldest()
            ->get();

        $groups = $items
            ->groupBy(fn (CartItem $item) => $item->listing->user_id)
            ->map(fn ($sellerItems) => [
                'seller' => $sellerItems->first()->listing->seller,
                'items' => $sellerItems->values(),
                'subtotal' => $sellerItems->filter->isAvailable()->sum(fn (CartItem $item) => self::poisha($item->listing->price)),
            ])
            ->sortBy(fn (array $group) => $group['seller']->name)
            ->values();

        return new CartSummary(
            groups: $groups,
            total: (int) $groups->sum('subtotal'),
            itemCount: $items->count(),
            availableCount: $items->filter->isAvailable()->count(),
            availableSellerCount: $groups->filter(fn (array $group) => $group['items']->contains->isAvailable())->count(),
        );
    }

    /** "1800.50" → 180050. Prices are numeric(10,2) strings, so this is exact. */
    private static function poisha(?string $price): int
    {
        return (int) round(((float) $price) * 100);
    }
}
