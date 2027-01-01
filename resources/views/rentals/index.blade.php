{{-- F11 My rentals: one list for items you rent, one for bookings of your own items. Newest first. --}}
<x-site-layout title="Your rentals">
    <section id="rentals" class="mx-auto max-w-5xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="rentals-title">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <h1 id="rentals-title" class="sign-paint text-4xl md:text-5xl">Your rentals</h1>
            <a href="{{ route('home') }}#fresh" class="link-paint font-semibold text-cobalt underline">Keep browsing</a>
        </div>

        <nav class="mb-6 flex gap-2" aria-label="Rental lists">
            <a href="{{ route('rentals.index') }}" class="chip" @if ($tab === 'renting') aria-current="true" @endif>Renting</a>
            <a href="{{ route('rentals.index', ['tab' => 'lending']) }}" class="chip" @if ($tab === 'lending') aria-current="true" @endif>Lending</a>
            <a href="{{ route('orders.index') }}" class="chip">Orders</a>
        </nav>

        @if ($rentals->isEmpty())
            <div class="plate mx-auto max-w-xl px-6 py-12 text-center">
                <x-icon name="box" class="mx-auto size-10 text-ink-soft" />
                <p class="mt-4 text-xl font-bold">No rentals yet.</p>
                <p class="mt-2 text-ink-soft">
                    {{ $tab === 'renting' ? 'Items you rent show up here once they are paid.' : 'When someone books one of your items, it shows up here.' }}
                </p>
                <a href="{{ route('home') }}#fresh" class="btn-paint btn-rani mt-6">Browse the board <x-icon name="arrow-right" /></a>
            </div>
        @else
            <ul class="flex flex-col gap-4">
                @foreach ($rentals as $rental)
                    @php
                        $cover = $rental->listing->images->first();
                        $other = $tab === 'renting' ? $rental->listing->seller : $rental->renter;
                    @endphp
                    <li>
                        <a href="{{ route('rentals.show', $rental) }}" class="plate group flex flex-wrap items-center gap-x-6 gap-y-2 px-5 py-4 transition hover:-translate-y-0.5">
                            <div class="size-14 shrink-0 overflow-hidden rounded-[var(--radius-control)] border-2 border-ink skeleton-tin" aria-hidden="true">
                                @if ($cover)
                                    <img src="{{ $cover->url() }}" alt="" class="size-full object-cover" style="{{ $cover->cropStyle() }}" loading="lazy">
                                @endif
                            </div>
                            <div class="min-w-0 flex-1 max-sm:basis-[60%]">
                                <p class="truncate font-bold group-hover:underline">{{ $rental->listing->title }}</p>
                                <p class="numerals text-sm text-ink-soft sm:truncate">
                                    {{ $tab === 'renting' ? 'From' : 'To' }} {{ $other->name }} ·
                                    {{ $rental->start_date->format('j M') }} – {{ $rental->end_date->format('j M Y') }} ({{ $rental->days() }} {{ Str::plural('day', $rental->days()) }})
                                </p>
                            </div>
                            <p class="numerals font-extrabold">{{ \App\Services\CartSummary::moneyFromDecimal($rental->rental_amount) }}</p>
                            <x-rental-status :status="$rental->status" />
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="mt-8">{{ $rentals->links() }}</div>
        @endif
    </section>
</x-site-layout>
