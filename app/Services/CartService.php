<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Enums\PaymentStatus;
use App\Exceptions\CartRefusal;
use App\Models\CartItem;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\OrderItem;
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
        if ($why = $user->tradeBan('buy')) {
            throw CartRefusal::account($why);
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

        return $user->cartItems()->createOrFirst(['listing_id' => $listing->id]); // two tabs at once: the unique index decides, no 500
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

        // Items held by the buyer's own open checkout stay buyable, so "go back and pay again" works.
        $held = OrderItem::query()
            ->whereIn('listing_id', $items->pluck('listing_id'))
            ->whereHas('order.payment', fn ($q) => $q->where('user_id', $user->id)->where('status', PaymentStatus::Initiated))
            ->pluck('listing_id');
        $items->each(fn (CartItem $item) => $item->heldByBuyer = $held->contains($item->listing_id));

        // F9: an accepted offer is this buyer's price (see Offer::pricesFor()).
        $prices = Offer::pricesFor($user, $items->pluck('listing'));
        $items->each(function (CartItem $item) use ($prices) {
            $item->pricePoisha = $prices[$item->listing_id]['poisha'];
            $item->offerPrice = $prices[$item->listing_id]['offer_id'] !== null;
        });

        $groups = $items
            ->groupBy(fn (CartItem $item) => $item->listing->user_id)
            ->map(fn ($sellerItems) => [
                'seller' => $sellerItems->first()->listing->seller,
                'items' => $sellerItems->values(),
                'subtotal' => $sellerItems->filter->isAvailable()->sum(fn (CartItem $item) => $item->pricePoisha),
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
}
