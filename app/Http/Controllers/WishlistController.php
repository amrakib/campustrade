<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Wishlist;
use App\Services\WishlistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** F14: the student's wishlist page, and the Save / Remove buttons on a listing. */
class WishlistController extends Controller
{
    public function __construct(private readonly WishlistService $wishlist) {}

    public function index(Request $request): View
    {
        return view('wishlist.index', [
            'listings' => $this->wishlist->savedBy($request->user())->paginate(12),
        ]);
    }

    public function store(Request $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('create', [Wishlist::class, $listing]);

        $saved = $this->wishlist->save($request->user(), $listing);

        return back()->with('status', $saved
            ? "Saved. We'll tell you if the price of {$listing->title} drops or it is sold."
            : 'That is already in your wishlist.');
    }

    public function destroy(Request $request, Listing $listing): RedirectResponse
    {
        $this->wishlist->remove($request->user(), $listing);

        return back()->with('status', 'Removed from your wishlist.');
    }
}
