<?php

namespace App\Http\Controllers;

use App\Exceptions\TrustRefusal;
use App\Http\Requests\StoreReviewRequest;
use App\Models\Order;
use App\Models\Rental;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** F18: the buyer reviews the seller of a completed order, or the renter the owner of a returned rental. Once each. */
class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function store(StoreReviewRequest $request, Order $order): RedirectResponse
    {
        Gate::authorize('view', $order); // only the buyer or seller of a real order may even try

        try {
            $this->reviews->reviewOrder($order, $request->user(), (int) $request->validated('rating'), $request->validated('comment'));
        } catch (TrustRefusal $refusal) {
            return redirect()->route('orders.show', $order)->withErrors(['rating' => $refusal->getMessage()]);
        }

        return redirect()->route('orders.show', $order)->with('status', 'Thanks, your review is posted.');
    }

    public function storeRental(StoreReviewRequest $request, Rental $rental): RedirectResponse
    {
        Gate::authorize('view', $rental); // only the renter or the owner of a real rental may even try

        try {
            $this->reviews->reviewRental($rental, $request->user(), (int) $request->validated('rating'), $request->validated('comment'));
        } catch (TrustRefusal $refusal) {
            return redirect()->route('rentals.show', $rental)->withErrors(['rating' => $refusal->getMessage()]);
        }

        return redirect()->route('rentals.show', $rental)->with('status', 'Thanks, your review is posted.');
    }
}
