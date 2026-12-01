{{--
    F9 on the listing page: the seller sees how many offers wait for an answer; a student sees their own offer
    (and what they can do with it), or the form to make one. $myOffer and $waitingOffers come from ListingController::show.
--}}
@php
    use App\Enums\OfferStatus;
    use App\Models\Offer;
    use App\Services\CartSummary;

    $money = fn ($amount) => CartSummary::moneyFromDecimal($amount);
@endphp

@if ($isOwner)
    @if ($waitingOffers > 0)
        <a href="{{ route('offers.index', ['tab' => 'selling']) }}" class="link-paint mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-cobalt underline">
            {{ $waitingOffers }} {{ Str::plural('offer', $waitingOffers) }} waiting for your answer <x-icon name="arrow-right" class="size-4" />
        </a>
    @endif
@elseif ($myOffer)
    <div class="mt-4 rounded-[var(--radius-control)] border-2 border-ink bg-tin px-3.5 py-3 text-sm" id="my-offer">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="font-bold">Your offer: <span class="numerals">{{ $money($myOffer->amount) }}</span></p>
            @include('offers.partials.status', ['offer' => $myOffer])
        </div>

        @if ($myOffer->status === OfferStatus::Pending)
            <p class="mt-1.5 text-ink-soft">The seller has until <time class="numerals" datetime="{{ $myOffer->expires_at->toIso8601String() }}">{{ $myOffer->expires_at->format('j M, g:i a') }}</time> to answer.</p>
        @elseif ($myOffer->status === OfferStatus::Countered)
            <p class="mt-1.5">The seller countered with <span class="numerals font-bold">{{ $money($myOffer->counter_amount) }}</span>. Answer by <time class="numerals" datetime="{{ $myOffer->expires_at->toIso8601String() }}">{{ $myOffer->expires_at->format('j M, g:i a') }}</time>.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <form method="POST" action="{{ route('offers.accept', $myOffer) }}">@csrf<button type="submit" class="btn-paint btn-marigold !min-h-9 !py-1.5 text-sm">Accept {{ $money($myOffer->counter_amount) }}</button></form>
                <form method="POST" action="{{ route('offers.reject', $myOffer) }}">@csrf<button type="submit" class="btn-paint btn-plate !min-h-9 !py-1.5 text-sm">Decline</button></form>
            </div>
        @elseif ($myOffer->status === OfferStatus::Accepted)
            <p class="mt-1.5">Agreed at <span class="numerals font-bold">{{ $money($myOffer->agreedAmount()) }}</span>. Add it to your cart and pay by <time class="numerals" datetime="{{ $myOffer->expires_at->toIso8601String() }}">{{ $myOffer->expires_at->format('j M, g:i a') }}</time>; your cart and checkout use this price.</p>
        @endif

        @can('withdraw', $myOffer)
            <form method="POST" action="{{ route('offers.withdraw', $myOffer) }}" class="mt-2">
                @csrf
                <button type="submit" class="link-paint link-paint-danger text-sm font-semibold text-ink-soft underline">Withdraw my offer</button>
            </form>
        @endcan
    </div>
@elseif (auth()->check() && Gate::allows('make', [Offer::class, $listing]))
    {{-- Open by default after a failed submit, so the error is in view. --}}
    <details class="group mt-4" @if ($errors->has('amount')) open @endif>
        <summary class="link-paint w-fit cursor-pointer text-sm font-semibold text-cobalt underline">Make an offer</summary>
        <form method="POST" action="{{ route('offers.store', $listing) }}" class="mt-3">
            @csrf
            <label for="offer-amount" class="mb-1.5 block text-sm font-semibold">Your price</label>
            <div class="flex gap-2">
                <div class="flex h-11 min-w-0 flex-1 items-center gap-1.5 rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 focus-within:shadow-[0_0_0_3px_var(--color-cobalt)] {{ $errors->has('amount') ? '!border-danger bg-[#fff6f6]' : '' }}">
                    <span class="font-semibold text-ink-soft">Tk</span>
                    <input id="offer-amount" name="amount" inputmode="decimal" required value="{{ old('amount') }}" placeholder="{{ number_format((float) $listing->price * 0.9) }}"
                           aria-invalid="{{ $errors->has('amount') ? 'true' : 'false' }}" @error('amount') aria-describedby="offer-amount-error" @enderror
                           class="h-full min-w-0 flex-1 border-0 bg-transparent p-0 font-semibold text-ink [font-variant-numeric:lining-nums_proportional-nums] focus:outline-none focus:ring-0">
                </div>
                <button type="submit" class="btn-paint btn-plate !min-h-11 shrink-0">Send offer</button>
            </div>
            <x-input-error id="offer-amount-error" :messages="$errors->get('amount')" />
            <p class="mt-1.5 text-xs text-ink-soft">Below {{ $money($listing->price) }}. The seller has 48 hours to accept, decline or counter.</p>
        </form>
    </details>
@endif
