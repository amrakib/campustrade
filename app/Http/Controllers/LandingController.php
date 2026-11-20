<?php

namespace App\Http\Controllers;

use App\Enums\ListingType;
use App\Enums\RentalStatus;
use App\Enums\ServiceBookingStatus;
use App\Http\Requests\LandingSearchRequest;
use App\Models\Category;
use App\Models\Listing;
use Illuminate\Http\Response;

/**
 * Public landing page: a working search over real active listings, plus real
 * examples of each way to trade. The full browse page belongs to F1/F2.
 */
class LandingController extends Controller
{
    private const RELATIONS = ['images', 'category', 'seller'];

    public function __invoke(LandingSearchRequest $request): Response
    {
        $category = $request->category();

        $board = [
            'listings' => Listing::query()
                ->active()
                ->with(self::RELATIONS)
                ->search($request->terms())
                ->when($category, fn ($query) => $query->where('category_id', $category->id))
                ->latest()
                ->paginate($request->perPage())
                ->withQueryString()
                ->fragment('fresh'),
            'categories' => Category::orderBy('name')->get(),
            'activeCategory' => $category,
            'terms' => $request->terms(),
            'perPage' => $request->perPage(),
            'perPageOptions' => LandingSearchRequest::PER_PAGE_OPTIONS,
            // F6: which board items are already in the signed-in student's cart.
            'cartListingIds' => $request->user()?->cartItems()->pluck('listing_id')->all() ?? [],
        ];

        // Filtering, searching and paging swap only the listings board in place (no full reload).
        if ($request->header('X-Fragment') === 'fresh') {
            return response()->view('partials.landing-fresh', $board)->header('Vary', 'X-Fragment');
        }

        return response()->view('landing', [
            ...$board,
            'showcase' => Listing::query()->active()->ofType(ListingType::Sale)->with(self::RELATIONS)->latest()->first(),
            'rentExample' => $this->rentExample(),
            'serviceExample' => $this->serviceExample(),
        ])->header('Vary', 'X-Fragment');
    }

    /** The rent listing with the most upcoming bookings, so the calendar shows real taken dates. */
    private function rentExample(): ?Listing
    {
        $upcoming = fn ($query) => $query
            ->where('status', '!=', RentalStatus::Cancelled)
            ->where('end_date', '>=', today());

        return Listing::query()
            ->active()
            ->ofType(ListingType::Rent)
            ->withCount(['rentals as upcoming_bookings' => $upcoming])
            ->with([...self::RELATIONS, 'rentals' => $upcoming])
            ->orderByDesc('upcoming_bookings')
            ->latest()
            ->first();
    }

    /** A service listing with its weekly slots and the bookings on their next occurrences. */
    private function serviceExample(): ?Listing
    {
        return Listing::query()
            ->active()
            ->ofType(ListingType::Service)
            ->has('serviceSlots')
            ->with([
                ...self::RELATIONS,
                'serviceSlots' => fn ($query) => $query->where('is_active', true)->orderBy('day_of_week')->orderBy('start_time'),
                'serviceSlots.bookings' => fn ($query) => $query
                    ->where('status', '!=', ServiceBookingStatus::Cancelled)
                    ->whereBetween('session_date', [today(), today()->addDays(6)]),
            ])
            ->latest()
            ->first();
    }
}
