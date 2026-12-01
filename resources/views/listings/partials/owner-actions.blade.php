{{--
    F1/F4: what the owner can do with this listing right now. Reversible actions are one click;
    marking sold and deleting ask once more, in place (no modal).
--}}
@php use App\Enums\ListingStatus; @endphp

@switch($listing->status)
    @case(ListingStatus::Active)
        @if ($listing->expiresSoon())
            <p class="rounded-[var(--radius-control)] border-2 border-ink bg-marigold/30 px-3 py-2.5 text-sm font-semibold">Comes off the board on <time datetime="{{ $listing->expires_at->toIso8601String() }}">{{ $listing->expires_at->format('j M') }}</time>. Renew to keep it up.</p>
            @can('renew', $listing)
                <form method="POST" action="{{ route('listings.renew', $listing) }}">
                    @csrf
                    <button type="submit" class="btn-paint btn-rani w-full">Renew for {{ config('campustrade.listing_lifetime_days') }} days</button>
                </form>
            @endcan
        @endif
        @break
    @case(ListingStatus::Reserved)
        <p class="rounded-[var(--radius-control)] border-2 border-ink bg-marigold/30 px-3 py-2.5 text-sm font-semibold">A buyer is paying for this right now. If the payment doesn't go through, it comes back on sale by itself.</p>
        @break
    @case(ListingStatus::Sold)
        <p class="rounded-[var(--radius-control)] border-2 border-ink bg-tin px-3 py-2.5 text-sm">Sold. It stays here for your records.</p>
        @break
    @case(ListingStatus::Removed)
        <p class="rounded-[var(--radius-control)] border-2 border-ink bg-tin px-3 py-2.5 text-sm">A moderator removed this listing, so only you can see it.</p>
        @break
    @case(ListingStatus::Withdrawn)
        <p class="mb-1 text-sm text-ink-soft">Only you can see this listing.</p>
        @can('republish', $listing)
            <form method="POST" action="{{ route('listings.republish', $listing) }}">
                @csrf
                <button type="submit" class="btn-paint btn-rani w-full">Put back on sale</button>
            </form>
        @endcan
        @break
    @case(ListingStatus::Expired)
        <p class="mb-1 text-sm text-ink-soft">This listing expired, so it's off the board.</p>
        @can('renew', $listing)
            <form method="POST" action="{{ route('listings.renew', $listing) }}">
                @csrf
                <button type="submit" class="btn-paint btn-rani w-full">Renew for {{ config('campustrade.listing_lifetime_days') }} days</button>
            </form>
        @endcan
        @break
@endswitch

@can('update', $listing)
    <a href="{{ route('listings.edit', $listing) }}" class="btn-paint {{ $listing->status === ListingStatus::Active && ! $listing->expiresSoon() ? 'btn-rani' : 'btn-plate' }} w-full">Edit listing</a>
@endcan

@can('markSold', $listing)
    <div x-data="{ asking: false }">
        <button type="button" class="btn-paint btn-plate w-full" x-show="!asking" @click="asking = true; $nextTick(() => $refs.confirm.focus())">Mark as sold</button>
        <form method="POST" action="{{ route('listings.mark-sold', $listing) }}" x-show="asking" x-cloak class="anim-pop flex flex-col gap-2 rounded-[var(--radius-control)] border-2 border-ink bg-tin p-3">
            @csrf
            <p class="text-sm">Sold it outside CampusTrade? It leaves the board for good.</p>
            <button type="submit" x-ref="confirm" class="btn-paint btn-marigold w-full">Yes, mark as sold</button>
            <button type="button" class="link-paint self-center text-sm font-semibold text-cobalt underline" @click="asking = false">Not yet</button>
        </form>
    </div>
@endcan

@can('withdraw', $listing)
    <form method="POST" action="{{ route('listings.withdraw', $listing) }}">
        @csrf
        <button type="submit" class="btn-paint btn-plate w-full">Withdraw</button>
    </form>
@endcan

@can('delete', $listing)
    <div x-data="{ asking: false }" class="mt-2 border-t-2 border-dashed border-tin-deep pt-3 text-center">
        <button type="button" class="link-paint link-paint-danger text-sm font-semibold text-danger underline underline-offset-4" x-show="!asking" @click="asking = true; $nextTick(() => $refs.confirm.focus())">Delete listing</button>
        <form method="POST" action="{{ route('listings.destroy', $listing) }}" x-show="asking" x-cloak class="anim-pop flex flex-col gap-2 text-left">
            @csrf
            @method('DELETE')
            <p class="text-sm">Delete it and its photos? This can't be undone. Listings that were ever ordered can only be withdrawn.</p>
            <button type="submit" x-ref="confirm" class="btn-paint w-full bg-danger text-white">Yes, delete</button>
            <button type="button" class="link-paint self-center text-sm font-semibold text-cobalt underline" @click="asking = false">Keep it</button>
        </form>
    </div>
@endcan
