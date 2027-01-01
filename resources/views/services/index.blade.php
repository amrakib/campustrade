{{-- F13 My sessions: one list for sessions you booked, one for bookings of your own services. --}}
<x-site-layout title="Your sessions">
    <section id="sessions" class="mx-auto max-w-5xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="sessions-title">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <h1 id="sessions-title" class="sign-paint text-4xl md:text-5xl">Your sessions</h1>
            <a href="{{ route('home') }}#fresh" class="link-paint font-semibold text-cobalt underline">Keep browsing</a>
        </div>

        <nav class="mb-6 flex flex-wrap gap-2" aria-label="Session lists">
            <a href="{{ route('service-bookings.index') }}" class="chip" @if ($tab === 'booked') aria-current="true" @endif>Booked</a>
            <a href="{{ route('service-bookings.index', ['tab' => 'providing']) }}" class="chip" @if ($tab === 'providing') aria-current="true" @endif>Providing</a>
            <a href="{{ route('orders.index') }}" class="chip">Orders</a>
        </nav>

        @if ($bookings->isEmpty())
            <div class="plate mx-auto max-w-xl px-6 py-12 text-center">
                <x-icon name="user" class="mx-auto size-10 text-ink-soft" />
                <p class="mt-4 text-xl font-bold">No sessions yet.</p>
                <p class="mt-2 text-ink-soft">
                    {{ $tab === 'booked' ? 'Tutoring and repair sessions you book show up here.' : 'When a student books one of your services, it shows up here.' }}
                </p>
                <a href="{{ route('home') }}#fresh" class="btn-paint btn-rani mt-6">Browse the board <x-icon name="arrow-right" /></a>
            </div>
        @else
            <ul class="flex flex-col gap-4">
                @foreach ($bookings as $booking)
                    @php
                        $listing = $booking->slot->listing;
                        $cover = $listing->images->first();
                        $other = $tab === 'booked' ? $listing->seller : $booking->student;
                    @endphp
                    <li>
                        <a href="{{ route('service-bookings.show', $booking) }}" class="plate group flex flex-wrap items-center gap-x-6 gap-y-2 px-5 py-4 transition hover:-translate-y-0.5">
                            <div class="size-14 shrink-0 overflow-hidden rounded-[var(--radius-control)] border-2 border-ink skeleton-tin" aria-hidden="true">
                                @if ($cover)
                                    <img src="{{ $cover->url() }}" alt="" class="size-full object-cover" style="{{ $cover->cropStyle() }}" loading="lazy">
                                @endif
                            </div>
                            <div class="min-w-0 flex-1 max-sm:basis-[60%]">
                                <p class="truncate font-bold group-hover:underline">{{ $listing->title }}</p>
                                <p class="numerals text-sm text-ink-soft sm:truncate">
                                    With {{ $other->name }} · {{ $booking->starts_at->format('D j M Y, g:i A') }}
                                </p>
                            </div>
                            <p class="numerals font-extrabold">{{ \App\Services\CartSummary::moneyFromDecimal($booking->price) }}</p>
                            <x-service-booking-status :booking="$booking" />
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="mt-8">{{ $bookings->links() }}</div>
        @endif
    </section>
</x-site-layout>
