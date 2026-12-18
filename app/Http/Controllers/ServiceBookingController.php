<?php

namespace App\Http\Controllers;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Enums\PaymentStatus;
use App\Enums\ServiceBookingStatus;
use App\Exceptions\PaymentGatewayError;
use App\Exceptions\ServiceBookingRefusal;
use App\Http\Requests\FinishServiceBookingRequest;
use App\Http\Requests\StoreServiceBookingRequest;
use App\Models\Listing;
use App\Models\ServiceBooking;
use App\Models\ServiceSlot;
use App\Services\CartSummary;
use App\Services\CheckoutService;
use App\Services\Payments\PaymentGateway;
use App\Services\ServiceBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** F13: book a session in a provider's weekly slot, see your sessions, join the video room, cancel. */
class ServiceBookingController extends Controller
{
    public function __construct(private readonly ServiceBookingService $bookings) {}

    /** My sessions: "Booked" (sessions I attend) and "Providing" (bookings of my services). Real bookings only. */
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'providing' ? 'providing' : 'booked';
        $user = $request->user();

        $bookings = ServiceBooking::query()
            ->when($tab === 'providing',
                fn ($q) => $q->whereHas('slot.listing', fn ($l) => $l->where('user_id', $user->id)),
                fn ($q) => $q->where('student_id', $user->id))
            ->confirmed()
            ->with(['slot.listing.images', 'slot.listing.seller', 'student', 'payment'])
            ->orderByDesc('starts_at')
            ->paginate(10)
            ->withQueryString();

        return view('services.index', ['bookings' => $bookings, 'tab' => $tab]);
    }

    /** The booking page: every session of the next weeks, with the taken ones crossed out. */
    public function create(Request $request, Listing $listing): View
    {
        abort_unless($listing->type === ListingType::Service && $listing->status === ListingStatus::Active, 404);
        abort_if($listing->isOwnedBy($request->user()), 403, "This is your own service, so you can't book it.");

        $slots = $listing->serviceSlots()->where('is_active', true)->orderBy('start_time')->get();

        // "slot id:date" of every session somebody already holds.
        $taken = ServiceBooking::query()
            ->whereIn('service_slot_id', $slots->modelKeys())
            ->where('status', '!=', ServiceBookingStatus::Cancelled)
            ->whereDate('session_date', '>=', today())
            ->get(['service_slot_id', 'session_date'])
            ->mapWithKeys(fn (ServiceBooking $b) => [$b->service_slot_id.':'.$b->session_date->toDateString() => true]);

        // One entry per session, sorted by start, then grouped under its day.
        $sessions = $slots
            ->flatMap(fn (ServiceSlot $slot) => array_map(fn ($start) => [
                'value' => $slot->id.':'.$start->toDateString(),
                'starts_at' => $start,
                'time' => $slot->timeRange(),
                'taken' => $taken->has($slot->id.':'.$start->toDateString()),
            ], $slot->upcomingStarts()))
            ->sortBy('starts_at')
            ->groupBy(fn (array $s) => $s['starts_at']->toDateString());

        return view('services.create', [
            'listing' => $listing->load(['images', 'seller']),
            'sessions' => $sessions,
            'price' => CartSummary::moneyFromDecimal($listing->price),
        ]);
    }

    /** Hold the session, then send the student to the payment page (a free service is booked at once). */
    public function store(StoreServiceBookingRequest $request, Listing $listing, PaymentGateway $gateway, CheckoutService $checkout): RedirectResponse
    {
        $slot = $listing->serviceSlots()->find($request->slotId());
        $date = $request->sessionDate();
        if (! $slot || ! $date) {
            throw ValidationException::withMessages(['session' => 'Pick a session from the list.']);
        }

        $booking = $this->bookings->book($request->user(), $slot, $date);

        if ($booking->payment === null) {
            return redirect()->route('service-bookings.show', $booking)->with('status', 'Session booked.');
        }

        try {
            return redirect()->away($gateway->start($booking->payment, $request->user()));
        } catch (PaymentGatewayError) {
            $checkout->cancel($booking->payment, PaymentStatus::Cancelled, 'Payment service unavailable');

            return redirect()->route('service-bookings.create', $listing)
                ->with('status', "The payment service didn't respond. Nothing was charged; try again.");
        }
    }

    public function show(ServiceBooking $booking): View
    {
        $this->open($booking, 'view');

        return view('services.show', [
            'booking' => $booking,
            'isProvider' => $booking->isProvider(auth()->user()),
            'price' => CartSummary::moneyFromDecimal($booking->price),
            // Paid, but the session was gone (payment arrived after the hold ran out): the money goes back.
            'refundDue' => $booking->status === ServiceBookingStatus::Cancelled
                && $booking->meeting_url === null && $booking->payment?->status === PaymentStatus::Paid,
        ]);
    }

    /** The video session, inside CampusTrade. Open from a few minutes before the start until the slot ends. */
    public function room(ServiceBooking $booking): View|RedirectResponse
    {
        $this->open($booking, 'view');

        if (Gate::denies('join', $booking)) {
            return redirect()->route('service-bookings.show', $booking)
                ->with('status', 'The video room opens '.config('campustrade.service_join_early_minutes').' minutes before the session and closes when it ends.');
        }

        return view('services.room', ['booking' => $booking]);
    }

    public function cancel(Request $request, ServiceBooking $booking): RedirectResponse
    {
        return $this->run($booking, 'Booking cancelled. The session is free for someone else.',
            fn () => $this->bookings->cancel($booking, $request->user()));
    }

    public function finish(FinishServiceBookingRequest $request, ServiceBooking $booking): RedirectResponse
    {
        $outcome = ServiceBookingStatus::from($request->validated('outcome'));

        return $this->run($booking, $outcome === ServiceBookingStatus::Completed ? 'Session marked as completed.' : 'Marked as no-show.',
            fn () => $this->bookings->finish($booking, $request->user(), $outcome));
    }

    /** Load what the pages and the policy read, then check the viewer is one of the two students. */
    private function open(ServiceBooking $booking, string $ability): void
    {
        $booking->load(['slot.listing.images', 'slot.listing.seller', 'student', 'payment']);
        Gate::authorize($ability, $booking);
    }

    private function run(ServiceBooking $booking, string $done, callable $action): RedirectResponse
    {
        $this->open($booking, 'view');

        try {
            $action();
        } catch (ServiceBookingRefusal $refusal) {
            $done = $refusal->getMessage();
        }

        return redirect()->route('service-bookings.show', $booking)->with('status', $done);
    }
}
