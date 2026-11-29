<?php

namespace App\Http\Controllers;

use App\Enums\ListingCondition;
use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Http\Requests\LandingSearchRequest;
use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use Illuminate\Http\Response;

/**
 * Public landing page: a working search over real active listings, plus sample
 * examples of each way to trade (never a real student's listing). The full browse page belongs to F1/F2.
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
                ->priceBetween($request->minPrice(), $request->maxPrice())
                ->when($request->condition(), fn ($query, $condition) => $query->where('condition', $condition))
                ->fromCampus($request->campus())
                ->sorted($request->sort())
                ->paginate($request->perPage())
                ->withQueryString()
                ->fragment('fresh'),
            'categories' => Category::orderBy('name')->get(),
            'activeCategory' => $category,
            'terms' => $request->terms(),
            'perPage' => $request->perPage(),
            'perPageOptions' => LandingSearchRequest::PER_PAGE_OPTIONS,
            // F2: the active search and filters, kept on every board link and in the filter form.
            'query' => $request->boardQuery(),
            'conditionOptions' => LandingSearchRequest::conditionOptions(),
            'sortOptions' => LandingSearchRequest::sortOptions(),
            'activeFilters' => $request->activeFilterCount(),
            'priceCeiling' => Listing::priceCeiling(),
            'canFilterCampus' => $request->user()?->campus !== null,
            // F6: which board items are already in the signed-in student's cart.
            'cartListingIds' => $request->user()?->cartItems()->pluck('listing_id')->all() ?? [],
        ];

        // Filtering, searching and paging swap only the listings board in place (no full reload).
        if ($request->header('X-Fragment') === 'fresh') {
            return response()->view('partials.landing-fresh', $board)->header('Vary', 'X-Fragment');
        }

        return response()->view('landing', [
            ...$board,
            'showcase' => $this->sampleItem(),
            // Day offsets from today that show as booked, and weekly slots (day, time, taken).
            'rentSample' => ['title' => 'Sample rental: camping tent', 'daily_rate' => 200, 'deposit' => 1500, 'booked' => [2, 3, 4, 9, 10]],
            'serviceSample' => ['title' => 'Sample tutoring session', 'price' => 600, 'slots' => [
                ['Mon', '16:00', false], ['Tue', '18:00', true], ['Thu', '16:00', false], ['Sat', '11:00', false],
            ]],
        ])->header('Vary', 'X-Fragment');
    }

    /**
     * A made-up item for the hero demo, so no real student's listing is promoted or shown
     * as "Reserved". It is never saved, so it has no page.
     */
    private function sampleItem(): Listing
    {
        $item = (new Listing)->forceFill([
            'type' => ListingType::Sale,
            'status' => ListingStatus::Active,
            'title' => 'Sample item: scientific calculator',
            'price' => 1200,
            'condition' => ListingCondition::Good,
            'pickup_location' => 'Library',
        ]);

        return $item
            ->setRelation('images', collect([(new ListingImage)->forceFill(['path' => '/images/sample-calculator.svg'])]))
            ->setRelation('category', (new Category)->forceFill(['name' => 'Electronics']))
            ->setRelation('seller', (new User)->forceFill(['name' => 'Sample seller']));
    }
}
