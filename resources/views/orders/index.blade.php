{{-- F8 My Orders: one list per side of the trade, newest first. --}}
<x-site-layout title="Your orders">
    <section id="orders" data-live="orders" class="mx-auto max-w-5xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="orders-title">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <h1 id="orders-title" class="sign-paint text-4xl md:text-5xl">Your orders</h1>
            <a href="{{ route('home') }}#fresh" class="link-paint font-semibold text-cobalt underline">Keep browsing</a>
        </div>

        <nav class="mb-6 flex flex-wrap gap-2" aria-label="Order lists">
            <a href="{{ route('orders.index') }}" class="chip" @if ($tab === 'buying') aria-current="true" @endif>Buying</a>
            <a href="{{ route('orders.index', ['tab' => 'selling']) }}" class="chip" @if ($tab === 'selling') aria-current="true" @endif>Selling</a>
            {{-- F11: rentals have their own list. --}}
            <a href="{{ route('rentals.index') }}" class="chip">Rentals</a>
            {{-- F13: so do booked service sessions. --}}
            <a href="{{ route('service-bookings.index') }}" class="chip">Sessions</a>
        </nav>

        @if ($orders->isEmpty())
            <div class="plate mx-auto max-w-xl px-6 py-12 text-center">
                <x-icon name="box" class="mx-auto size-10 text-ink-soft" />
                <p class="mt-4 text-xl font-bold">No orders yet.</p>
                <p class="mt-2 text-ink-soft">
                    {{ $tab === 'buying' ? 'Things you buy show up here once they are paid.' : 'When someone buys your listing, the order shows up here.' }}
                </p>
                <a href="{{ route('home') }}#fresh" class="btn-paint btn-rani mt-6">Browse the board <x-icon name="arrow-right" /></a>
            </div>
        @else
            <ul class="flex flex-col gap-4">
                @foreach ($orders as $order)
                    @php $other = $tab === 'buying' ? $order->seller : $order->buyer; @endphp
                    <li>
                        <a href="{{ route('orders.show', $order) }}" class="plate group flex flex-wrap items-center gap-x-6 gap-y-2 px-5 py-4 transition hover:-translate-y-0.5">
                            @php $cover = $order->items->first()?->listing->images->first(); @endphp
                            <div class="size-14 shrink-0 overflow-hidden rounded-[var(--radius-control)] border-2 border-ink skeleton-tin" aria-hidden="true">
                                @if ($cover)
                                    <img src="{{ $cover->url() }}" alt="" class="size-full object-cover" style="{{ $cover->cropStyle() }}" loading="lazy">
                                @endif
                            </div>
                            <div class="min-w-0 flex-1 max-sm:basis-[60%]">
                                <p class="numerals font-bold group-hover:underline">{{ $order->number }}</p>
                                <p class="truncate text-sm text-ink-soft">
                                    {{ $tab === 'buying' ? 'From' : 'To' }} {{ $other->name }} · {{ $order->items->pluck('title')->join(', ') }}
                                </p>
                            </div>
                            <p class="numerals font-extrabold">{{ \App\Services\CartSummary::moneyFromDecimal($order->subtotal) }}</p>
                            <x-order-status :status="$order->status" />
                            <time class="w-full text-xs text-ink-soft sm:w-auto" datetime="{{ $order->created_at->toIso8601String() }}">{{ $order->created_at->format('j M Y') }}</time>
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="mt-8">{{ $orders->links() }}</div>
        @endif
    </section>
</x-site-layout>
