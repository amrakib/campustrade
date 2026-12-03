<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\ListingView;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * F5: similar items under a listing, and the For You page from a student's viewing history.
 * Prices are compared in PostgreSQL (numeric), never as PHP floats; a rental is priced by its daily rate.
 * A student's own listings never appear.
 */
class RecommendationService
{
    /** "Similar" means within this share of the price, either way (SRS: ±30%). */
    private const BAND = '0.3';

    /** One row per (student, listing), bumped on each visit. The seller's own visits don't count. */
    public function recordView(User $user, Listing $listing): void
    {
        if ($listing->isOwnedBy($user)) {
            return;
        }

        ListingView::query()->upsert(
            [['user_id' => $user->id, 'listing_id' => $listing->id, 'view_count' => 1, 'last_viewed_at' => now()]],
            ['user_id', 'listing_id'],
            ['view_count' => DB::raw('listing_views.view_count + 1'), 'last_viewed_at'],
        );
    }

    /** Same category and type, priced within the band, closest price first. */
    public function similarTo(Listing $listing, ?User $viewer, int $limit = 4): Collection
    {
        $amount = $listing->price ?? $listing->daily_rate;

        return Listing::active()
            ->with(['images', 'category', 'seller'])
            ->where('category_id', $listing->category_id)
            ->where('type', $listing->type)
            ->whereKeyNot($listing->id)
            ->when($viewer, fn ($query) => $query->where('user_id', '!=', $viewer->id))
            ->whereRaw('coalesce(price, daily_rate) between ?::numeric * (1 - ?::numeric) and ?::numeric * (1 + ?::numeric)', [$amount, self::BAND, $amount, self::BAND])
            ->orderByRaw('abs(coalesce(price, daily_rate) - ?::numeric)', [$amount])
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Listings like the ones the student opened: for each (category, type) they looked at, the price
     * band they saw widened by 30% each way. Most-viewed and most recent tastes first; already-seen
     * listings are left out, since the point is to find new ones.
     */
    public function forYou(User $user, int $limit = 12): Collection
    {
        $tastes = DB::table('listing_views')
            ->join('listings', 'listings.id', '=', 'listing_views.listing_id')
            ->where('listing_views.user_id', $user->id)
            ->groupBy('listings.category_id', 'listings.type')
            ->select('listings.category_id', 'listings.type')
            ->selectRaw('sum(listing_views.view_count) as weight, max(listing_views.last_viewed_at) as last_seen')
            ->selectRaw('min(coalesce(listings.price, listings.daily_rate)) * (1 - ?::numeric) as low', [self::BAND])
            ->selectRaw('max(coalesce(listings.price, listings.daily_rate)) * (1 + ?::numeric) as high', [self::BAND]);

        return Listing::active()
            ->with(['images', 'category', 'seller'])
            ->joinSub($tastes, 'tastes', fn (JoinClause $join) => $join
                ->on('tastes.category_id', '=', 'listings.category_id')
                ->on('tastes.type', '=', 'listings.type'))
            ->whereRaw('coalesce(listings.price, listings.daily_rate) between tastes.low and tastes.high')
            ->where('listings.user_id', '!=', $user->id)
            ->whereNotIn('listings.id', ListingView::query()->where('user_id', $user->id)->select('listing_id'))
            ->select('listings.*')
            ->orderByDesc('tastes.weight')
            ->orderByDesc('tastes.last_seen')
            ->latest('listings.created_at')
            ->orderByDesc('listings.id')
            ->limit($limit)
            ->get();
    }

    public function hasHistory(User $user): bool
    {
        return $user->listingViews()->exists();
    }
}
