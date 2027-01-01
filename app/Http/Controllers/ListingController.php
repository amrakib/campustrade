<?php

namespace App\Http\Controllers;

use App\Enums\ListingCondition;
use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Enums\OfferStatus;
use App\Exceptions\ListingChanged;
use App\Exceptions\ListingRefusal;
use App\Http\Requests\StoreListingRequest;
use App\Http\Requests\UpdateListingRequest;
use App\Models\Category;
use App\Models\Listing;
use App\Notifications\ListingExpiringSoon;
use App\Services\ListingService;
use App\Services\RecommendationService;
use App\Services\WishlistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** F1: posting, viewing, editing and deleting listings. The rules live in ListingPolicy and ListingService. */
class ListingController extends Controller
{
    public function __construct(private readonly ListingService $listings) {}

    /** Filters on My listings: name => the statuses it shows (null = all). */
    private const MINE_FILTERS = [
        'all' => null,
        'on-sale' => [ListingStatus::Active],
        'reserved' => [ListingStatus::Reserved],
        'sold' => [ListingStatus::Sold],
        'hidden' => [ListingStatus::Withdrawn, ListingStatus::Expired, ListingStatus::Removed],
    ];

    /** My listings: every listing I posted, newest first, filtered by status, with a count per filter. */
    public function mine(Request $request): View
    {
        $show = in_array($request->query('show'), array_keys(self::MINE_FILTERS), true) ? $request->query('show') : 'all';
        $statuses = self::MINE_FILTERS[$show];
        $user = $request->user();

        $perStatus = $user->listings()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts = collect(self::MINE_FILTERS)->map(fn (?array $group) => $group === null
            ? $perStatus->sum()
            : collect($group)->sum(fn (ListingStatus $status) => $perStatus[$status->value] ?? 0));

        // F4: expiry reminders are answered here, so the My listings badge clears.
        $user->unreadNotifications()->where('type', ListingExpiringSoon::class)->update(['read_at' => now()]);

        return view('listings.mine', [
            'listings' => $user->listings()
                ->with(['images', 'category', 'seller'])
                ->when($statuses, fn ($query) => $query->whereIn('status', $statuses))
                ->latest()
                ->paginate(12)
                ->withQueryString(),
            'show' => $show,
            'counts' => $counts,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Listing::class);

        return view('listings.create', $this->formOptions());
    }

    public function store(StoreListingRequest $request): RedirectResponse
    {
        $listing = $this->listings->create($request->user(), $request->validated(), $request->file('photos', []), $request->photoLayout());

        return redirect()->route('listings.show', $listing)->with('status', 'Your listing is live.');
    }

    /** Public for live listings; withdrawn, expired and removed ones exist only for their owner. */
    public function show(Request $request, Listing $listing, RecommendationService $recommendations, WishlistService $wishlist): View
    {
        abort_unless(Gate::allows('view', $listing), 404);

        $listing->load(['images', 'category', 'seller', 'questions' => fn ($query) => $query->with('asker')->latest()]); // F21: the Q&A section
        $user = $request->user();
        if ($user) {
            $recommendations->recordView($user, $listing); // F5: viewing history for For You
        }

        return view('listings.show', [
            'listing' => $listing,
            'similar' => $recommendations->similarTo($listing, $user), // F5
            'isOwner' => $user !== null && $listing->isOwnedBy($user),
            'inCart' => $user !== null && $user->cartItems()->where('listing_id', $listing->id)->exists(),
            'isSaved' => $user !== null && $wishlist->isSaved($user, $listing), // F14
            // F9: the buyer's offer still in play here, and for the seller, how many offers await an answer.
            'myOffer' => $user ? $listing->offers()->where('buyer_id', $user->id)->live()->latest()->first() : null,
            'waitingOffers' => $user && $listing->isOwnedBy($user) && $listing->status === ListingStatus::Active ? $listing->offers()->where('status', OfferStatus::Pending)->where('expires_at', '>', now())->count() : 0,
        ]);
    }

    public function edit(Request $request, Listing $listing): View|RedirectResponse
    {
        abort_unless($listing->isOwnedBy($request->user()), 403);

        if (Gate::denies('update', $listing)) {
            return redirect()->route('listings.show', $listing)->with('status', "Reserved and sold listings can't be edited.");
        }

        return view('listings.edit', ['listing' => $listing->load('images'), ...$this->formOptions()]);
    }

    public function update(UpdateListingRequest $request, Listing $listing): RedirectResponse
    {
        try {
            $this->listings->update($listing, $request->user(), $request->validated(), $request->removeImageIds(), $request->file('photos', []), $request->photoLayout());
        } catch (ListingChanged $changed) {
            return redirect()->route('listings.show', $listing)->with('status', $changed->getMessage());
        }

        return redirect()->route('listings.show', $listing)->with('status', 'Your changes are saved.');
    }

    public function destroy(Request $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->isOwnedBy($request->user()), 403);

        try {
            $this->listings->delete($listing, $request->user());
        } catch (ListingChanged|ListingRefusal $refused) {
            return back()->with('status', $refused->getMessage());
        }

        return redirect()->route('listings.mine')->with('status', 'Listing deleted.');
    }

    /** @return array<string, mixed> */
    private function formOptions(): array
    {
        return [
            'categories' => Category::orderBy('name')->get(),
            'types' => ListingType::cases(),
            'conditions' => ListingCondition::options(),
        ];
    }
}
