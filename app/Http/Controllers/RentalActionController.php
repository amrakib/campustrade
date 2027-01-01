<?php

namespace App\Http\Controllers;

use App\Exceptions\RentalChanged;
use App\Http\Requests\SettleRentalRequest;
use App\Models\Rental;
use App\Services\CartSummary;
use App\Services\RentalBookingService;
use App\Services\RentalReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/** F12: the owner's two steps on a rental: hand the item over, then check it back in. F11: either student cancels before that. */
class RentalActionController extends Controller
{
    public function __construct(private readonly RentalReturnService $returns) {}

    public function cancel(Request $request, Rental $rental, RentalBookingService $bookings): RedirectResponse
    {
        return $this->run($rental, 'Rental cancelled. The renter has the money back in their wallet.',
            fn () => $bookings->cancel($rental, $request->user()));
    }

    public function pickUp(Request $request, Rental $rental): RedirectResponse
    {
        return $this->run($rental, 'Marked as picked up. Check it back in here when it is returned.',
            fn () => $this->returns->pickUp($rental, $request->user()));
    }

    public function settle(SettleRentalRequest $request, Rental $rental): RedirectResponse
    {
        return $this->run($rental, 'Return recorded and the deposit is settled.', fn () => $this->returns->settle(
            $rental,
            $request->user(),
            Carbon::parse($request->validated('returned_on')),
            CartSummary::poisha($request->validated('damage_fee')),
            $request->validated('damage_notes'),
        ));
    }

    private function run(Rental $rental, string $done, callable $action): RedirectResponse
    {
        $rental->load(['listing', 'payment']);
        Gate::authorize('view', $rental);

        try {
            $action();
        } catch (RentalChanged $changed) {
            $done = $changed->getMessage();
        }

        return redirect()->route('rentals.show', $rental)->with('status', $done);
    }
}
