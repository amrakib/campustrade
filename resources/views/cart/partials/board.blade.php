{{--
    F6 cart board: items grouped by seller (one order per seller at checkout), a subtotal
    per seller and the total. Unavailable items stay listed, taped over, and are not counted.
--}}
@php
    use App\Services\CartSummary;
    use Illuminate\Support\Str;
@endphp

<div id="cart-board" data-swap>
    @if ($summary->isEmpty())
        <div class="plate anim-fade mx-auto flex max-w-xl flex-col items-center gap-4 px-6 py-14 text-center">
            <x-icon name="box" class="size-12 text-ink-soft" />
            <p class="text-2xl font-bold">Your cart is empty.</p>
            <p class="max-w-sm text-ink-soft">Add textbooks, gadgets or anything else for sale on the board. Your cart keeps them together by seller.</p>
            <a href="{{ route('home') }}#fresh" class="btn-paint btn-rani">Browse the board <x-icon name="arrow-right" /></a>
        </div>
    @else
        <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <ul class="flex flex-col gap-6" aria-label="Items by seller">
                @foreach ($summary->groups as $group)
                    @php $seller = $group['seller']; @endphp
                    <li class="plate overflow-hidden">
                        <div class="ornament-band h-3 border-t-0" aria-hidden="true"></div>
                        <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 border-b-2 border-dashed border-tin-deep px-5 py-4">
                            <h2 class="text-lg font-bold">
                                From {{ $seller->name }}
                                @if ($seller->trust_score !== null)
                                    <span class="numerals ml-1 inline-flex items-center gap-0.5 text-sm font-semibold"><x-icon name="star" class="size-4 fill-marigold" />{{ $seller->trust_score }}</span>
                                @endif
                            </h2>
                            <p class="text-sm text-ink-soft">One order and one meetup with this seller at checkout.</p>
                        </div>

                        <ul class="divide-y-2 divide-dashed divide-tin-deep">
                            @foreach ($group['items'] as $item)
                                @php
                                    $listing = $item->listing;
                                    $available = $item->isAvailable();
                                    $image = $listing->images->first();
                                @endphp
                                <li class="cart-row group relative flex items-center gap-4 px-5 py-4 {{ $available ? '' : 'bg-tin/60' }}">
                                    <div class="relative size-20 shrink-0 overflow-hidden rounded-[var(--radius-control)] border-2 border-ink skeleton-tin">
                                        @if ($image)
                                            <img src="{{ $image->url() }}" alt="" class="size-full object-cover" style="{{ $image->cropStyle() }}" loading="lazy">
                                        @endif
                                        @unless ($available)
                                            <div class="tape absolute inset-x-[-10%] top-1/2 h-4 -translate-y-1/2 -rotate-12" aria-hidden="true"></div>
                                        @endunless
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <p class="line-clamp-2 break-words font-bold leading-snug">
                                            {{-- The whole row opens the listing; Remove sits above the link. Withdrawn or expired listings have no public page. --}}
                                            @can('view', $listing)
                                                <a href="{{ route('listings.show', $listing) }}" class="transition-colors duration-300 after:absolute after:inset-0 after:content-[''] group-hover:text-[#8a6200] focus-visible:underline">{{ $listing->title }}</a>
                                            @else
                                                {{ $listing->title }}
                                            @endcan
                                        </p>
                                        <p class="mt-0.5 flex flex-wrap items-center gap-x-3 text-sm text-ink-soft">
                                            @if ($listing->pickup_location)
                                                <span class="inline-flex items-center gap-1"><x-icon name="pin" class="size-4" />{{ $listing->pickup_location }}</span>
                                            @endif
                                            @if ($listing->condition)
                                                <span>{{ $listing->condition->label() }}</span>
                                            @endif
                                        </p>
                                        @unless ($available)
                                            <p class="mt-1 text-sm font-bold text-danger">{{ $listing->status->label() }}: no longer available, not counted in your total.</p>
                                        @endunless
                                    </div>

                                    <div class="relative z-10 flex shrink-0 flex-col items-end gap-2">
                                        <p class="numerals text-lg font-extrabold {{ $available ? '' : 'text-ink-soft line-through' }}">{{ CartSummary::money($item->pricePoisha) }}</p>
                                        @if ($item->offerPrice)
                                            {{-- F9: the buyer's accepted offer sets this price. --}}
                                            <p class="numerals -mt-1.5 text-xs text-ink-soft">Your offer · <span class="line-through">{{ CartSummary::moneyFromDecimal($listing->price) }}</span></p>
                                        @endif
                                        <form method="POST" action="{{ route('cart.destroy', $item) }}" data-cart-form x-data="{ busy: false }" @submit="busy = true" @cart-done="busy = false">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="pill icon-turn relative inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-sm font-semibold text-ink-soft transition-colors duration-300 hover:text-danger" :disabled="busy" aria-label="Remove {{ $listing->title }} from your cart">
                                                <x-icon name="close" class="size-4" />
                                                <span x-text="busy ? 'Removing…' : 'Remove'">Remove</span>
                                            </button>
                                        </form>
                                    </div>
                                </li>
                            @endforeach
                        </ul>

                        <div class="flex items-baseline justify-between border-t-2 border-ink bg-tin/50 px-5 py-3">
                            <span class="font-semibold">Subtotal from {{ Str::of($seller->name)->before(' ') }}</span>
                            <span class="numerals text-lg font-extrabold">{{ CartSummary::money($group['subtotal']) }}</span>
                        </div>
                    </li>
                @endforeach
            </ul>

            <aside class="plate overflow-hidden lg:sticky lg:top-24" aria-label="Cart total">
                <div class="ornament-band h-3 border-t-0" aria-hidden="true"></div>
                <div class="flex flex-col gap-4 p-6">
                    <div>
                        <p class="text-sm font-semibold text-ink-soft">Total</p>
                        <p class="cart-total numerals sign text-5xl">{{ CartSummary::money($summary->total) }}</p>
                    </div>
                    <p class="text-sm text-ink-soft">
                        {{ $summary->availableCount }} {{ Str::plural('item', $summary->availableCount) }} from {{ $summary->availableSellerCount }} {{ Str::plural('seller', $summary->availableSellerCount) }}. Each seller is a separate order and meetup.
                    </p>
                    @if ($summary->availableCount < $summary->itemCount)
                        @php $gone = $summary->itemCount - $summary->availableCount; @endphp
                        <p class="rounded-[var(--radius-control)] border-2 border-ink bg-marigold/30 px-3 py-2 text-sm font-semibold">
                            {{ $gone }} {{ Str::plural('item', $gone) }} {{ $gone === 1 ? 'is' : 'are' }} no longer available and {{ $gone === 1 ? "isn't" : "aren't" }} counted. Remove {{ $gone === 1 ? 'it' : 'them' }} when you like.
                        </p>
                    @endif
                    @if ($summary->availableCount > 0)
                        <a href="{{ route('checkout.show') }}" class="btn-paint btn-marigold h-12 w-full text-base">Checkout</a>
                    @else
                        <span class="btn-paint btn-plate h-12 w-full text-base" aria-disabled="true">Checkout</span>
                        <p class="-mt-2 text-center text-sm text-ink-soft">Nothing here can be bought right now.</p>
                    @endif
                </div>
            </aside>
        </div>
    @endif
</div>
