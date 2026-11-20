{{-- F7 review page: what you're paying for, by seller, then one Pay button. Unavailable items are left out. --}}
@php
    use App\Services\CartSummary;
    use Illuminate\Support\Str;

    $money = fn ($decimal) => CartSummary::money((int) round(((float) $decimal) * 100));
    $total = CartSummary::money($summary->total);
@endphp
<x-site-layout title="Checkout">
    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="checkout-title">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-3">
            <h1 id="checkout-title" class="sign-paint m-paint text-5xl md:text-6xl">Checkout</h1>
            <a href="{{ route('cart.index') }}" class="link-paint font-semibold text-cobalt underline">Back to your cart</a>
        </div>

        <form method="POST" action="{{ route('checkout.store') }}" x-data="{ busy: false }" @submit="busy = true"
              class="grid grid-cols-[minmax(0,1fr)] items-start gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
            @csrf
            <input type="hidden" name="expected_total" value="{{ $summary->total }}">

            @foreach (['listing_ids', 'listing_ids.0', 'expected_total'] as $field)
                @error($field)<p class="plate px-4 py-3 font-bold text-danger lg:col-span-2" role="alert">{{ $message }}</p>@enderror
            @endforeach

            <ul class="flex flex-col gap-6" aria-label="Items by seller">
                @foreach ($summary->groups as $group)
                    @php
                        $seller = $group['seller'];
                        $items = $group['items']->filter(fn ($i) => $i->isAvailable());
                    @endphp
                    @continue($items->isEmpty())
                    <li class="plate overflow-hidden">
                        <div class="ornament-band h-3 border-t-0" aria-hidden="true"></div>
                        <div class="border-b-2 border-dashed border-tin-deep px-5 py-4">
                            <h2 class="text-lg font-bold">From {{ $seller->name }}</h2>
                            <p class="text-sm text-ink-soft">One order and one meetup with this seller.</p>
                        </div>
                        <ul class="divide-y-2 divide-dashed divide-tin-deep">
                            @foreach ($items as $item)
                                <li class="flex items-center gap-4 px-5 py-4">
                                    <input type="hidden" name="listing_ids[]" value="{{ $item->listing_id }}">
                                    <div class="min-w-0 flex-1">
                                        <p class="line-clamp-2 break-words font-bold leading-snug">{{ $item->listing->title }}</p>
                                        @if ($item->listing->pickup_location)
                                            <p class="mt-0.5 inline-flex items-center gap-1 text-sm text-ink-soft"><x-icon name="pin" class="size-4" />{{ $item->listing->pickup_location }}</p>
                                        @endif
                                    </div>
                                    <p class="numerals shrink-0 text-lg font-extrabold">{{ $money($item->listing->price) }}</p>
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

            <aside class="plate overflow-hidden lg:sticky lg:top-24" aria-label="Payment total">
                <div class="ornament-band h-3 border-t-0" aria-hidden="true"></div>
                <div class="flex flex-col gap-4 p-6">
                    <div>
                        <p class="text-sm font-semibold text-ink-soft">Total</p>
                        <p class="numerals sign text-5xl">{{ $total }}</p>
                    </div>
                    <p class="text-sm text-ink-soft">{{ $summary->availableCount }} {{ Str::plural('item', $summary->availableCount) }} from {{ $summary->availableSellerCount }} {{ Str::plural('seller', $summary->availableSellerCount) }}.</p>
                    @if ($summary->availableCount < $summary->itemCount)
                        <p class="rounded-[var(--radius-control)] border-2 border-ink bg-marigold/30 px-3 py-2 text-sm font-semibold">Items that are no longer available were left out.</p>
                    @endif
                    <button type="submit" class="btn-paint btn-marigold h-12 w-full text-base" :disabled="busy" :aria-busy="busy.toString()">
                        <span x-text="busy ? 'Opening the payment page…' : @js('Pay '.$total.' with SSLCommerz')">Pay {{ $total }} with SSLCommerz</span>
                    </button>
                    <p class="text-center text-sm text-ink-soft">We hold these items for you for {{ config('campustrade.checkout_hold_minutes') }} minutes while you pay.</p>
                </div>
            </aside>
        </form>
    </section>
</x-site-layout>
