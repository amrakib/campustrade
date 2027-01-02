<?php

namespace App\Http\Controllers;

use App\Enums\WantedRequestStatus;
use App\Http\Requests\StoreWantedRequestRequest;
use App\Models\Category;
use App\Models\WantedRequest;
use App\Notifications\WantedListingPosted;
use App\Services\WantedRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** F3: my wanted requests, the listings matching each, and posting or closing a request. */
class WantedRequestController extends Controller
{
    public function __construct(private readonly WantedRequestService $wanted) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $unseen = $user->unreadNotifications()->where('type', WantedListingPosted::class);

        $view = view('wanted.index', [
            'requests' => $user->wantedRequests()->with('category')->latest()->get()
                ->map(fn (WantedRequest $w) => ['request' => $w, 'matches' => $w->status === WantedRequestStatus::Open ? $this->wanted->matchesFor($w) : collect()]), // closed ones show no matches
            // "wantedId:listingId" pairs announced since the last visit, shown as New.
            'newMatches' => (clone $unseen)->get()->map(fn ($n) => $n->data['wanted_request_id'].':'.$n->data['listing_id'])->all(),
            'categories' => Category::orderBy('name')->get(),
        ]);
        $unseen->update(['read_at' => now()]);

        return $view;
    }

    public function store(StoreWantedRequestRequest $request): RedirectResponse
    {
        $this->wanted->post($request->user(), $request->validated());

        return redirect()->route('wanted.index')->with('status', "Posted. We'll tell you when a matching listing appears.");
    }

    public function close(WantedRequest $wantedRequest): RedirectResponse
    {
        Gate::authorize('close', $wantedRequest);
        $this->wanted->close($wantedRequest);

        return redirect()->route('wanted.index')->with('status', 'Request closed.');
    }
}
