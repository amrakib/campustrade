<?php

namespace App\Http\Controllers;

use App\Exceptions\ListingChanged;
use App\Models\Listing;
use App\Services\ListingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * F1: the owner's buttons on a listing. Only the owner gets past the first check; whether the
 * action is allowed right now is decided by ListingService on the locked row, so a stale page
 * or a double click gets a friendly message instead of an error.
 */
class ListingActionController extends Controller
{
    public function __construct(private readonly ListingService $listings) {}

    public function withdraw(Request $request, Listing $listing): RedirectResponse
    {
        return $this->run($request, $listing, 'Listing withdrawn. Only you can see it now.', fn () => $this->listings->withdraw($listing, $request->user()));
    }

    public function republish(Request $request, Listing $listing): RedirectResponse
    {
        return $this->run($request, $listing, 'Your listing is back on sale.', fn () => $this->listings->republish($listing, $request->user()));
    }

    public function renew(Request $request, Listing $listing): RedirectResponse
    {
        $done = 'Renewed. It stays on the board for another '.config('campustrade.listing_lifetime_days').' days.';

        return $this->run($request, $listing, $done, fn () => $this->listings->renew($listing, $request->user()));
    }

    public function markSold(Request $request, Listing $listing): RedirectResponse
    {
        return $this->run($request, $listing, 'Marked as sold.', fn () => $this->listings->markSold($listing, $request->user()));
    }

    private function run(Request $request, Listing $listing, string $done, callable $action): RedirectResponse
    {
        abort_unless($listing->isOwnedBy($request->user()), 403);

        try {
            $action();
        } catch (ListingChanged $changed) {
            $done = $changed->getMessage();
        }

        return back(fallback: route('listings.show', $listing))->with('status', $done);
    }
}
