@props(['listing', 'inCart' => false, 'error' => null])
{{--
    F6 "Add to cart" control for a sale listing. One element (#add-to-cart-{id}) so the
    server can send back its new state and the page swaps it in place.
    States: guest, own listing, sold/reserved, already in cart, add.
--}}
@php
    use App\Enums\ListingStatus;
    use App\Enums\ListingType;

    $isSale = $listing->type === ListingType::Sale;
    $user = auth()->user();
    $own = $user && $listing->user_id === $user->id;
    $unavailableLabel = match ($listing->status) {
        ListingStatus::Active => null,
        ListingStatus::Sold => 'Sold',
        ListingStatus::Reserved => 'Reserved',
        default => 'Unavailable',
    };
@endphp

@if ($isSale)
    <div id="add-to-cart-{{ $listing->id }}" data-swap {{ $attributes->merge(['class' => 'flex flex-col gap-1.5']) }}>
        @guest
            <a href="{{ route('login') }}" class="btn-paint btn-plate w-full !min-h-10 text-sm">Log in to buy</a>
        @else
            @if ($own)
                <span class="btn-paint btn-plate w-full !min-h-10 text-sm" aria-disabled="true">Your listing</span>
            @elseif ($unavailableLabel)
                <span class="btn-paint btn-plate w-full !min-h-10 text-sm" aria-disabled="true">{{ $unavailableLabel }}</span>
            @elseif (! $user->canTrade())
                {{-- admins and suspended students: nothing to press --}}
            @elseif ($inCart)
                <a href="{{ route('cart.index') }}" class="btn-paint btn-marigold cart-added w-full !min-h-10 text-sm">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10" /></svg>
                    In cart
                </a>
            @else
                <form method="POST" action="{{ route('cart.store') }}" data-cart-form x-data="{ busy: false }" @submit="busy = true" @cart-done="busy = false">
                    @csrf
                    <input type="hidden" name="listing_id" value="{{ $listing->id }}">
                    <button type="submit" class="btn-paint btn-rani w-full !min-h-10 text-sm" :disabled="busy" :aria-busy="busy.toString()">
                        <svg x-show="busy" x-cloak class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" stroke-dasharray="40 20" /></svg>
                        <x-icon name="plus" class="size-4" x-show="!busy" />
                        <span x-text="busy ? 'Adding…' : 'Add to cart'">Add to cart</span>
                    </button>
                </form>
            @endif
        @endguest

        @if ($error)
            <p class="anim-nudge text-sm font-semibold text-danger" role="alert">{{ $error }}</p>
        @endif
    </div>
@endif
