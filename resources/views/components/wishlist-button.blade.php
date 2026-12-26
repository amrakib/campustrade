{{--
    F14: Save / Remove button for the listing page. Guests get a link to log in; the seller sees nothing;
    nobody is offered "Save" on a listing that is sold or hidden (a saved one can still be removed).
--}}
@props(['listing'])

@php
    use App\Enums\ListingStatus;
    use App\Services\WishlistService;

    $user = auth()->user();
    $own = $user && $listing->isOwnedBy($user);
    $saved = $user && ! $own && app(WishlistService::class)->isSaved($user, $listing);
    $open = in_array($listing->status, [ListingStatus::Active, ListingStatus::Reserved], true);
    $heart = 'M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z';
@endphp

@if (! $own)
    @if ($saved)
        <form method="POST" action="{{ route('wishlist.destroy', $listing) }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn-paint btn-plate w-full">
                <svg class="size-5 text-rani" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="{{ $heart }}" /></svg>
                Saved: remove from wishlist
            </button>
        </form>
    @elseif ($open && $user)
        <form method="POST" action="{{ route('wishlist.store', $listing) }}">
            @csrf
            <button type="submit" class="btn-paint btn-plate w-full">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="{{ $heart }}" /></svg>
                Save to wishlist
            </button>
        </form>
    @elseif ($open)
        <a href="{{ route('login') }}" class="btn-paint btn-plate w-full">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="{{ $heart }}" /></svg>
            Log in to save this
        </a>
    @endif
@endif
