<?php

namespace App\Services;

use App\Enums\ListingType;
use App\Enums\WantedRequestStatus;
use App\Models\Listing;
use App\Models\User;
use App\Models\WantedRequest;
use App\Notifications\WantedListingPosted;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * F3: wanted requests. A request matches a listing when the listing's text matches the
 * keywords (the same full-text search as the board), it is in the requested category
 * (if one was given) and costs no more than the maximum price (if one was given).
 */
class WantedRequestService
{
    public function post(User $user, array $data): WantedRequest
    {
        $wanted = $user->wantedRequests()->make($data);
        $wanted->expires_at = now()->addDays((int) config('campustrade.wanted_request_lifetime_days'));
        $wanted->save();

        return $wanted;
    }

    public function close(WantedRequest $wanted): void
    {
        $wanted->forceFill(['status' => WantedRequestStatus::Closed])->save();
    }

    /** Tell every requester whose open request matches a newly posted listing. Returns how many were told. */
    public function notifyMatches(Listing $listing): int
    {
        $amount = $listing->type === ListingType::Rent ? $listing->daily_rate : $listing->price;

        return WantedRequest::query()
            ->with('user')
            ->where('status', WantedRequestStatus::Open)
            ->where('expires_at', '>', now())
            ->where('user_id', '!=', $listing->user_id)
            ->where(fn (Builder $q) => $q->whereNull('category_id')->orWhere('category_id', $listing->category_id))
            ->where(fn (Builder $q) => $q->whereNull('max_price')->orWhere('max_price', '>=', $amount))
            ->whereRaw("(select search_vector from listings where id = ?) @@ websearch_to_tsquery('english', wanted_requests.keywords)", [$listing->id])
            ->get()
            ->each(fn (WantedRequest $wanted) => $wanted->user->notify(new WantedListingPosted($wanted, $listing)))
            ->count();
    }

    /**
     * Active listings that match a request right now, newest first.
     *
     * @return Collection<int, Listing>
     */
    public function matchesFor(WantedRequest $wanted, int $limit = 4): Collection
    {
        return Listing::query()
            ->active()
            ->with(['images', 'category', 'seller'])
            ->search($wanted->keywords)
            ->when($wanted->category_id, fn (Builder $q, int $category) => $q->where('category_id', $category))
            ->priceBetween(null, $wanted->max_price)
            ->where('user_id', '!=', $wanted->user_id)
            ->latest()
            ->limit($limit)
            ->get();
    }

    /** Close requests past their 30 days. Returns how many. */
    public function expireOld(): int
    {
        return WantedRequest::query()
            ->where('status', WantedRequestStatus::Open)
            ->where('expires_at', '<=', now())
            ->update(['status' => WantedRequestStatus::Expired]);
    }
}
