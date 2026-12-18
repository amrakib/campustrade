<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreServiceSlotRequest;
use App\Models\Listing;
use App\Models\ServiceSlot;
use App\Services\ServiceSlotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** F13: the provider's weekly timetable for one service listing. */
class ServiceSlotController extends Controller
{
    public function __construct(private readonly ServiceSlotService $slots) {}

    public function index(Listing $listing): View
    {
        Gate::authorize('create', [ServiceSlot::class, $listing]);

        return view('services.slots', [
            'listing' => $listing,
            'slots' => $listing->serviceSlots()->where('is_active', true)->orderBy('day_of_week')->orderBy('start_time')->get(),
            'days' => Carbon::getDays(),
        ]);
    }

    public function store(StoreServiceSlotRequest $request, Listing $listing): RedirectResponse
    {
        $slot = $this->slots->publish(
            $listing,
            (int) $request->validated('day_of_week'),
            $request->validated('start_time'),
            $request->validated('end_time'),
        );

        return redirect()->route('service-slots.index', $listing)
            ->with('status', "Slot added: every {$slot->dayName()}, {$slot->timeRange()}.");
    }

    public function destroy(ServiceSlot $slot): RedirectResponse
    {
        $slot->load('listing');
        Gate::authorize('delete', $slot);

        $deleted = $this->slots->remove($slot);

        return redirect()->route('service-slots.index', $slot->listing)->with('status', $deleted
            ? 'Slot removed.'
            : 'Slot removed. Sessions that were already booked in it still take place.');
    }
}
