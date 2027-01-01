<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Enums\OfferStatus;
use App\Enums\OrderStatus;
use App\Enums\PayoutStatus;
use App\Enums\ReportStatus;
use App\Models\Message;
use App\Models\Offer;
use App\Models\Order;
use App\Models\PayoutRequest;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ListingExpiringSoon;
use App\Notifications\WantedListingPosted;

/** The navbar counts: shown on every page (AppServiceProvider) and sent with each live update (LiveUpdates). */
class NavCounts
{
    public function __construct(private readonly CartService $cart) {}

    /** @return array{cart: int, orders: int, offers: int, wanted: int, renew: int, messages: int, notifications: int, admin: int} */
    public function for(User $user): array
    {
        return [
            'cart' => $this->cart->count($user), // F6
            // F8: new paid orders to confirm (seller), handed-over ones to confirm receipt (buyer).
            'orders' => Order::query()
                ->where(fn ($q) => $q->where('seller_id', $user->id)->where('status', OrderStatus::Placed))
                ->orWhere(fn ($q) => $q->where('buyer_id', $user->id)->where('status', OrderStatus::HandedOver))->count(),
            // F9: pending offers on my listings that are still on sale, and counters on my offers.
            'offers' => Offer::query()->where('expires_at', '>', now())->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('status', OfferStatus::Pending)->whereHas('listing', fn ($l) => $l->where('user_id', $user->id)->where('status', ListingStatus::Active)))
                ->orWhere(fn ($q) => $q->where('status', OfferStatus::Countered)->where('buyer_id', $user->id)))->count(),
            // F3: listings matching my wanted requests that I haven't looked at yet.
            'wanted' => $user->unreadNotifications()->where('type', WantedListingPosted::class)->count(),
            // F4: reminders that one of my listings is about to expire.
            'renew' => $user->unreadNotifications()->where('type', ListingExpiringSoon::class)->count(),
            // F16: messages the other student wrote that I have not opened yet.
            'messages' => Message::query()->whereNull('read_at')->where('sender_id', '!=', $user->id)
                ->whereHas('conversation', fn ($q) => $q->where(fn ($q) => $q->where('buyer_id', $user->id)->orWhere('seller_id', $user->id)))->count(),
            // F17: every alert I have not read.
            'notifications' => $user->unreadNotifications()->count(),
            // F19/F20: for admins, open reports plus payouts waiting for approval.
            'admin' => $user->isAdmin()
                ? Report::query()->where('status', ReportStatus::Open)->count() + PayoutRequest::query()->where('status', PayoutStatus::Pending)->count()
                : 0,
        ];
    }
}
