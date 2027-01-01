<?php

namespace App\Http\Controllers;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Exceptions\PaymentGatewayError;
use App\Http\Requests\StoreRentalRequest;
use App\Models\Listing;
use App\Models\Rental;
use App\Services\CartSummary;
use App\Services\CheckoutService;
use App\Services\Payments\PaymentGateway;
use App\Services\RentalBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** F11: book a rental for a date range, and see your rentals (as renter and as owner). */
class RentalController extends Controller
{
    /** My rentals: "Renting" (items I booked) and "Lending" (bookings of my items). Paid bookings only. */
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'lending' ? 'lending' : 'renting';
        $user = $request->user();

        $rentals = Rental::query()
            ->when($tab === 'lending',
                fn ($q) => $q->whereHas('listing', fn ($l) => $l->where('user_id', $user->id)),
                fn ($q) => $q->where('renter_id', $user->id))
            ->wasPaid()
            ->with(['listing.images', 'listing.seller', 'renter'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('rentals.index', ['rentals' => $rentals, 'tab' => $tab]);
    }

    /** The booking form, with the date ranges that are already taken. */
    public function create(Request $request, Listing $listing): View
    {
        abort_unless($listing->type === ListingType::Rent && $listing->status === ListingStatus::Active, 404);
        abort_if($listing->isOwnedBy($request->user()), 403, "This is your own listing, so you can't rent it.");

        $booked = Rental::query()
            ->where('listing_id', $listing->id)
            ->whereIn('status', [RentalStatus::Confirmed, RentalStatus::Active])
            ->whereDate('end_date', '>=', today())
            ->orderBy('start_date')
            ->get(['start_date', 'end_date']);

        return view('rentals.create', [
            'listing' => $listing->load('images'),
            'booked' => $booked,
            'maxDays' => (int) config('campustrade.rental_max_days'),
        ]);
    }

    /** Hold the dates, then send the renter to the payment page. */
    public function store(StoreRentalRequest $request, Listing $listing, RentalBookingService $bookings, PaymentGateway $gateway, CheckoutService $checkout): RedirectResponse
    {
        $rental = $bookings->book(
            $request->user(),
            $listing,
            Carbon::parse($request->validated('start_date')),
            Carbon::parse($request->validated('end_date')),
        );

        try {
            return redirect()->away($gateway->start($rental->payment, $request->user()));
        } catch (PaymentGatewayError) {
            $checkout->cancel($rental->payment, PaymentStatus::Cancelled, 'Payment service unavailable');

            return redirect()->route('rentals.create', $listing)
                ->with('status', "The payment service didn't respond. Nothing was charged; try again.");
        }
    }

    public function show(Rental $rental): View
    {
        $rental->load(['listing.images', 'listing.seller', 'renter', 'payment', 'review.reviewer']);
        Gate::authorize('view', $rental);

        return view('rentals.show', [
            'rental' => $rental,
            'isOwner' => $rental->isOwner(auth()->user()),
            'rent' => CartSummary::moneyFromDecimal($rental->rental_amount),
            'deposit' => CartSummary::moneyFromDecimal($rental->deposit_amount),
            'total' => CartSummary::money($rental->totalDuePoisha()),
            // Cancelled after paying, or the payment arrived after the hold ran out: the renter got it all back.
            'refunded' => $rental->status === RentalStatus::Cancelled && $rental->payment?->status === PaymentStatus::Paid,
        ]);
    }
}
