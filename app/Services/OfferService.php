<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Enums\OfferStatus;
use App\Exceptions\OfferRefusal;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * F9 Offers: each action locks the offer row, re-checks the policy on the locked row (the page may be
 * stale) and only then changes it. Every new offer, counter and acceptance gives the other side 48 hours.
 * The other side hears about each change live (LiveUpdates): their badge, a message, and their open pages refresh.
 */
class OfferService
{
    public function __construct(
        private readonly LiveUpdates $live,
        private readonly NotificationService $notifications,
    ) {}

    /** @throws OfferRefusal */
    public function make(User $buyer, Listing $listing, int $amountPoisha): Offer
    {
        $listing->refresh();

        if (! Gate::forUser($buyer)->allows('make', [Offer::class, $listing])) {
            throw OfferRefusal::notAllowed();
        }
        if ($amountPoisha <= 0 || $amountPoisha >= CartSummary::poisha($listing->price)) {
            throw OfferRefusal::tooHigh($listing->price);
        }
        // The scheduler may not have run yet: an offer past its 48 hours must not block a new one.
        $listing->offers()->where('buyer_id', $buyer->id)
            ->whereIn('status', [OfferStatus::Pending, OfferStatus::Countered, OfferStatus::Accepted])
            ->where('expires_at', '<=', now())
            ->update(['status' => OfferStatus::Expired, 'updated_at' => now()]);

        $live = $listing->offers()->where('buyer_id', $buyer->id)->live()->first();
        if ($live) {
            throw $live->status === OfferStatus::Accepted ? OfferRefusal::agreed() : OfferRefusal::alreadyOpen();
        }

        try {
            $offer = $listing->offers()->make(['amount' => $amountPoisha / 100, 'expires_at' => $this->deadline()]);
            $offer->buyer()->associate($buyer)->save();
        } catch (QueryException $e) {
            // Two submits at once: the partial unique index allows one open offer per buyer per listing.
            throw $e->getCode() === '23505' ? OfferRefusal::alreadyOpen() : $e;
        }

        $this->tell($listing->seller, $offer, "{$buyer->name} offered {$this->money($offer->amount)} for {$listing->title}.");

        return $offer;
    }

    /** The seller accepts a pending offer, or the buyer accepts the seller's counter. */
    public function accept(Offer $offer, User $user): Offer
    {
        $o = $this->act($offer, function (Offer $o) use ($user) {
            $this->mustBeTheirTurn($o, $user);
            $o->forceFill(['status' => OfferStatus::Accepted, 'responded_at' => now(), 'expires_at' => $this->deadline()])->save();
        });

        return tap($o, fn () => $user->is($o->buyer)
            ? $this->tell($o->listing->seller, $o, "{$o->buyer->name} accepted your counter of {$this->money($o->counter_amount)} for {$o->listing->title}.")
            : $this->tell($o->buyer, $o, "{$user->name} accepted your offer of {$this->money($o->amount)} for {$o->listing->title}. Add it to your cart."));
    }

    /** The seller rejects a pending offer, or the buyer declines the seller's counter. */
    public function reject(Offer $offer, User $user): Offer
    {
        $o = $this->act($offer, function (Offer $o) use ($user) {
            $this->mustBeTheirTurn($o, $user);
            $o->forceFill(['status' => OfferStatus::Rejected, 'responded_at' => now()])->save();
        });

        return tap($o, fn () => $user->is($o->buyer)
            ? $this->tell($o->listing->seller, $o, "{$o->buyer->name} declined your counter for {$o->listing->title}.")
            : $this->tell($o->buyer, $o, "{$user->name} declined your offer of {$this->money($o->amount)} for {$o->listing->title}."));
    }

    public function counter(Offer $offer, User $seller, int $amountPoisha): Offer
    {
        $o = $this->act($offer, function (Offer $o) use ($seller, $amountPoisha) {
            if (! Gate::forUser($seller)->allows('respond', $o)) {
                throw OfferRefusal::stale();
            }
            $this->mustBeOnSale($o);
            if ($amountPoisha <= CartSummary::poisha($o->amount) || $amountPoisha >= CartSummary::poisha($o->listing->price)) {
                throw OfferRefusal::counterRange($o->amount, $o->listing->price);
            }
            $o->forceFill([
                'status' => OfferStatus::Countered,
                'counter_amount' => $amountPoisha / 100,
                'responded_at' => now(),
                'expires_at' => $this->deadline(),
            ])->save();
        });

        return tap($o, fn () => $this->tell($o->buyer, $o, "{$seller->name} countered with {$this->money($o->counter_amount)} for {$o->listing->title}."));
    }

    public function withdraw(Offer $offer, User $buyer): Offer
    {
        $o = $this->act($offer, function (Offer $o) use ($buyer) {
            if (! Gate::forUser($buyer)->allows('withdraw', $o)) {
                throw OfferRefusal::stale();
            }
            $o->forceFill(['status' => OfferStatus::Withdrawn])->save();
        });

        return tap($o, fn () => $this->tell($o->listing->seller, $o, "{$buyer->name} withdrew their offer for {$o->listing->title}."));
    }

    /** Mark overdue open and accepted offers expired. Returns how many. */
    public function expireDue(): int
    {
        return Offer::query()
            ->whereIn('status', [OfferStatus::Pending, OfferStatus::Countered, OfferStatus::Accepted])
            ->where('expires_at', '<=', now())
            ->update(['status' => OfferStatus::Expired, 'updated_at' => now()]);
    }

    /** Pending: the seller's turn. Countered: the buyer's turn. Anyone else, or too late: refused. */
    private function mustBeTheirTurn(Offer $offer, User $user): void
    {
        if (Gate::forUser($user)->allows('respond', $offer)) {
            $this->mustBeOnSale($offer);

            return;
        }
        if (! Gate::forUser($user)->allows('answerCounter', $offer)) {
            throw OfferRefusal::stale();
        }
        $this->mustBeOnSale($offer);
    }

    private function mustBeOnSale(Offer $offer): void
    {
        if ($offer->listing->status !== ListingStatus::Active) {
            throw OfferRefusal::notOnSale();
        }
    }

    /** @param  callable(Offer): void  $change */
    private function act(Offer $offer, callable $change): Offer
    {
        return DB::transaction(function () use ($offer, $change) {
            $locked = Offer::query()->lockForUpdate()->with(['listing.seller', 'buyer'])->findOrFail($offer->id);
            $change($locked);

            return $locked;
        });
    }

    /** Live: $to's badge and offer pages refresh, and they read $message. F17: it is also kept in their notification centre. */
    private function tell(User $to, Offer $offer, string $message): void
    {
        $tab = $to->id === $offer->buyer_id ? [] : ['tab' => 'selling'];
        $url = route('offers.index', $tab);

        // F17: stored first, so the navbar counts sent with the live message already include it.
        $this->notifications->notify($to, 'offer', 'Offer update', $message, $url, toast: false);
        $this->live->user($to, ['offers', 'listing:'.$offer->listing_id], $message, $url);
    }

    private function money(string $amount): string
    {
        return CartSummary::moneyFromDecimal($amount);
    }

    private function deadline(): Carbon
    {
        return now()->addHours((int) config('campustrade.offer_lifetime_hours'));
    }
}
