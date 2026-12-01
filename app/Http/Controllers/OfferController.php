<?php

namespace App\Http\Controllers;

use App\Exceptions\OfferRefusal;
use App\Http\Requests\OfferAmountRequest;
use App\Models\Listing;
use App\Models\Offer;
use App\Services\OfferService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * F9: the offers page and the offer actions. Only the two parties reach an offer (the route checks
 * "view"); whose turn it is, and whether the offer is still open, OfferService decides on the locked row.
 */
class OfferController extends Controller
{
    public function __construct(private readonly OfferService $offers) {}

    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'selling' ? 'selling' : 'buying';
        $user = $request->user();

        $offers = Offer::query()
            ->when($tab === 'buying',
                fn ($q) => $q->where('buyer_id', $user->id),
                fn ($q) => $q->whereHas('listing', fn ($l) => $l->where('user_id', $user->id)))
            ->with(['listing.images', 'listing.seller', 'buyer'])
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('offers.index', ['offers' => $offers, 'tab' => $tab]);
    }

    public function store(OfferAmountRequest $request, Listing $listing): RedirectResponse
    {
        try {
            $this->offers->make($request->user(), $listing, $request->amountPoisha());
        } catch (OfferRefusal $refusal) {
            return back()->withErrors(['amount' => $refusal->getMessage()])->withInput();
        }

        return back()->with('status', 'Offer sent. The seller has 48 hours to answer.');
    }

    public function accept(Request $request, Offer $offer): RedirectResponse
    {
        return $this->run($offer, 'Offer accepted. The buyer has 48 hours to buy at this price.', fn () => $this->offers->accept($offer, $request->user()), $request);
    }

    public function reject(Request $request, Offer $offer): RedirectResponse
    {
        return $this->run($offer, 'Offer declined.', fn () => $this->offers->reject($offer, $request->user()));
    }

    public function counter(OfferAmountRequest $request, Offer $offer): RedirectResponse
    {
        Gate::authorize('view', $offer);

        try {
            $this->offers->counter($offer, $request->user(), $request->amountPoisha());
        } catch (OfferRefusal $refusal) {
            return back()->withErrors(['amount' => $refusal->getMessage()], "counter-{$offer->id}")->withInput();
        }

        return back()->with('status', 'Counter sent. The buyer has 48 hours to answer.');
    }

    public function withdraw(Request $request, Offer $offer): RedirectResponse
    {
        return $this->run($offer, 'Offer withdrawn.', fn () => $this->offers->withdraw($offer, $request->user()));
    }

    /** An answer that lost the race (withdrawn, expired, already answered) comes back as a message. */
    private function run(Offer $offer, string $done, callable $action, ?Request $request = null): RedirectResponse
    {
        Gate::authorize('view', $offer);

        try {
            $result = $action();
        } catch (OfferRefusal $refusal) {
            return back()->with('status', $refusal->getMessage());
        }

        // The buyer accepting a counter gets told what to do next.
        if ($request && $result->buyer_id === $request->user()->id) {
            $done = 'Counter accepted. Add it to your cart within 48 hours to buy at this price.';
        }

        return back()->with('status', $done);
    }
}
