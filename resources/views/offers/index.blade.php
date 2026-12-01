{{-- F9 Offers: offers I made (buying) and offers on my listings (selling), newest activity first. --}}
@php
    use App\Enums\OfferStatus;
    use App\Services\CartSummary;

    $money = fn ($amount) => CartSummary::moneyFromDecimal($amount);
    $field = 'flex h-9 min-w-0 items-center gap-1 rounded-xl border-2 border-ink bg-white px-2.5 text-sm focus-within:shadow-[0_0_0_3px_var(--color-cobalt)]';
@endphp
<x-site-layout title="Your offers">
    <section id="offers" data-live="offers" class="mx-auto max-w-5xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="offers-title">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <h1 id="offers-title" class="sign-paint text-4xl md:text-5xl">Your offers</h1>
            <a href="{{ route('home') }}#fresh" class="link-paint font-semibold text-cobalt underline">Keep browsing</a>
        </div>

        <nav class="mb-6 flex gap-2" aria-label="Offer lists">
            <a href="{{ route('offers.index') }}" class="chip" @if ($tab === 'buying') aria-current="true" @endif>Offers I made</a>
            <a href="{{ route('offers.index', ['tab' => 'selling']) }}" class="chip" @if ($tab === 'selling') aria-current="true" @endif>Offers on my listings</a>
        </nav>

        @if ($offers->isEmpty())
            <div class="plate mx-auto max-w-xl px-6 py-12 text-center">
                <x-icon name="box" class="mx-auto size-10 text-ink-soft" />
                <p class="mt-4 text-xl font-bold">No offers yet.</p>
                <p class="mt-2 text-ink-soft">
                    {{ $tab === 'buying' ? 'Open any item for sale and choose "Make an offer" to suggest your own price.' : 'When someone offers a price on one of your listings, it shows up here for you to answer.' }}
                </p>
                <a href="{{ route('home') }}#fresh" class="btn-paint btn-rani mt-6">Browse the board <x-icon name="arrow-right" /></a>
            </div>
        @else
            <ul class="flex flex-col gap-4">
                @foreach ($offers as $offer)
                    @php
                        $listing = $offer->listing;
                        $cover = $listing->images->first();
                        $live = $offer->expires_at->isFuture();
                    @endphp
                    <li class="plate px-5 py-4" id="offer-{{ $offer->id }}">
                        <div class="flex flex-wrap items-center gap-x-5 gap-y-3">
                            <div class="size-14 shrink-0 overflow-hidden rounded-[var(--radius-control)] border-2 border-ink skeleton-tin" aria-hidden="true">
                                @if ($cover)
                                    <img src="{{ $cover->url() }}" alt="" class="size-full object-cover" style="{{ $cover->cropStyle() }}" loading="lazy">
                                @endif
                            </div>
                            <div class="min-w-0 flex-1 basis-40">
                                <a href="{{ route('listings.show', $listing) }}" class="font-bold transition-colors duration-300 hover:text-[#8a6200]">{{ $listing->title }}</a>
                                <p class="text-sm text-ink-soft">
                                    {{ $tab === 'buying' ? 'From '.Str::of($listing->seller->name)->before(' ') : 'By '.Str::of($offer->buyer->name)->before(' ') }}
                                    · listed at <span class="numerals">{{ $money($listing->price) }}</span>
                                </p>
                            </div>
                            {{-- Phones: amounts and status take their own line under the title. --}}
                            <div class="flex w-full items-center justify-between gap-4 sm:w-auto sm:justify-end">
                                <div class="sm:text-right">
                                    <p class="numerals text-lg font-extrabold">{{ $money($offer->amount) }}</p>
                                    @if ($offer->counter_amount)
                                        <p class="numerals text-sm text-ink-soft">countered <span class="font-bold text-ink">{{ $money($offer->counter_amount) }}</span></p>
                                    @endif
                                </div>
                                @include('offers.partials.status')
                            </div>
                        </div>

                        @if ($live && in_array($offer->status, [OfferStatus::Pending, OfferStatus::Countered, OfferStatus::Accepted], true))
                            <p class="mt-2 text-xs text-ink-soft">
                                {{ match ($offer->status) {
                                    OfferStatus::Accepted => 'Buy at this price by',
                                    OfferStatus::Countered => ($tab === 'buying' ? 'Your answer is due by' : 'The buyer answers by'),
                                    default => ($tab === 'selling' ? 'Your answer is due by' : 'The seller answers by'),
                                } }}
                                <time class="numerals" datetime="{{ $offer->expires_at->toIso8601String() }}">{{ $offer->expires_at->format('j M, g:i a') }}</time>
                            </p>
                        @endif

                        {{-- Only the moves that are this person's to make; no row at all when there are none. --}}
                        @php $buyNow = $tab === 'buying' && $live && $offer->status === OfferStatus::Accepted; @endphp
                        @if ($buyNow || Gate::any(['respond', 'answerCounter', 'withdraw'], $offer))
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            @can('respond', $offer)
                                <form method="POST" action="{{ route('offers.accept', $offer) }}">@csrf<button type="submit" class="btn-paint btn-marigold !min-h-9 !py-1.5 text-sm">Accept</button></form>
                                <form method="POST" action="{{ route('offers.reject', $offer) }}">@csrf<button type="submit" class="btn-paint btn-plate !min-h-9 !py-1.5 text-sm">Decline</button></form>
                                @php $bag = $errors->getBag("counter-{$offer->id}"); @endphp
                                <form method="POST" action="{{ route('offers.counter', $offer) }}" class="flex items-center gap-2">
                                    @csrf
                                    <label for="counter-{{ $offer->id }}" class="sr-only">Counter price in Taka</label>
                                    <div class="{{ $field }} {{ $bag->any() ? '!border-danger' : '' }}">
                                        <span class="font-semibold text-ink-soft">Tk</span>
                                        <input id="counter-{{ $offer->id }}" name="amount" inputmode="decimal" required placeholder="Your price" value="{{ $bag->any() ? old('amount') : '' }}"
                                               aria-invalid="{{ $bag->any() ? 'true' : 'false' }}" @if ($bag->any()) aria-describedby="counter-{{ $offer->id }}-error" @endif
                                               class="h-full w-24 min-w-0 border-0 bg-transparent p-0 font-semibold [font-variant-numeric:lining-nums_proportional-nums] focus:outline-none focus:ring-0">
                                    </div>
                                    <button type="submit" class="btn-paint btn-plate !min-h-9 !py-1.5 text-sm">Counter</button>
                                </form>
                            @endcan
                            @can('answerCounter', $offer)
                                <form method="POST" action="{{ route('offers.accept', $offer) }}">@csrf<button type="submit" class="btn-paint btn-marigold !min-h-9 !py-1.5 text-sm">Accept {{ $money($offer->counter_amount) }}</button></form>
                                <form method="POST" action="{{ route('offers.reject', $offer) }}">@csrf<button type="submit" class="btn-paint btn-plate !min-h-9 !py-1.5 text-sm">Decline</button></form>
                            @endcan
                            @can('withdraw', $offer)
                                <form method="POST" action="{{ route('offers.withdraw', $offer) }}">@csrf<button type="submit" class="link-paint link-paint-danger text-sm font-semibold text-ink-soft underline">Withdraw</button></form>
                            @endcan
                            @if ($buyNow)
                                <a href="{{ route('listings.show', $listing) }}" class="btn-paint btn-rani !min-h-9 !py-1.5 text-sm">Buy at {{ $money($offer->agreedAmount()) }} <x-icon name="arrow-right" /></a>
                            @endif
                        </div>
                        @endif
                        @isset($bag)
                            <x-input-error id="counter-{{ $offer->id }}-error" :messages="$bag->get('amount')" />
                            @php unset($bag); @endphp
                        @endisset
                    </li>
                @endforeach
            </ul>

            <div class="mt-8">{{ $offers->links() }}</div>
        @endif
    </section>
</x-site-layout>
