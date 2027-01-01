{{-- F11 one rental: the item, the dates, what was paid, and where the booking stands. --}}
@php
    use App\Enums\RentalStatus;
    $cover = $rental->listing->images->first();
    $status = $rental->status;
@endphp
<x-site-layout :title="'Rental: '.$rental->listing->title">
    <section id="rental" class="mx-auto max-w-5xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="rental-title">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 id="rental-title" class="sign-paint text-4xl md:text-5xl">Rental</h1>
                <p class="mt-3 text-ink-soft">
                    {{ $isOwner ? 'Rented to '.$rental->renter->name : 'Rented from '.$rental->listing->seller->name }}
                    · booked {{ $rental->created_at->format('j M Y') }}
                </p>
            </div>
            <a href="{{ route('rentals.index', $isOwner ? ['tab' => 'lending'] : []) }}" class="link-paint font-semibold text-cobalt underline">All rentals</a>
        </div>


        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="flex flex-col gap-6">
                <div class="plate overflow-hidden">
                    <div class="ornament-band h-3 border-t-0" aria-hidden="true"></div>
                    <div class="flex items-center gap-4 px-5 py-4">
                        <div class="size-16 shrink-0 overflow-hidden rounded-[var(--radius-control)] border-2 border-ink skeleton-tin" aria-hidden="true">
                            @if ($cover)
                                <img src="{{ $cover->url() }}" alt="" class="size-full object-cover" style="{{ $cover->cropStyle() }}" loading="lazy">
                            @endif
                        </div>
                        <a href="{{ route('listings.show', $rental->listing) }}" class="min-w-0 flex-1 font-semibold transition-colors duration-300 hover:text-[#8a6200]">{{ $rental->listing->title }}</a>
                    </div>
                    <dl class="numerals grid grid-cols-[minmax(0,1fr)_auto] gap-x-4 gap-y-2 border-t-2 border-dashed border-tin-deep px-5 py-4 text-sm">
                        <dt class="font-semibold text-ink-soft">Dates</dt>
                        <dd class="text-right">{{ $rental->start_date->format('D j M') }} – {{ $rental->end_date->format('D j M Y') }}</dd>
                        @if ($rental->listing->pickup_location)
                            <dt class="font-semibold text-ink-soft">Pickup</dt>
                            <dd class="text-right">{{ $rental->listing->pickup_location }}</dd>
                        @endif
                        <dt>{{ $rental->days() }} {{ Str::plural('day', $rental->days()) }} × {{ \App\Services\CartSummary::moneyFromDecimal($rental->daily_rate) }}</dt>
                        <dd class="text-right font-semibold">{{ $rent }}</dd>
                        <dt>Refundable deposit</dt>
                        <dd class="text-right font-semibold">{{ $deposit }}</dd>
                    </dl>
                    <div class="flex items-baseline justify-between border-t-2 border-ink bg-tin px-5 py-3">
                        <span class="font-bold">{{ $status === RentalStatus::PendingPayment ? 'To pay' : 'Paid' }}</span>
                        <span class="numerals text-xl font-extrabold">{{ $total }}</span>
                    </div>
                </div>

                {{-- F12: the return and deposit settlement panel is added here. --}}
                @includeIf('rentals.partials.settlement')

                {{-- F18: the renter rates the owner once the item is back; both sides see the review --}}
                @include('reviews.panel', ['reviewable' => $rental, 'reviewerId' => $rental->renter_id, 'reviewed' => $rental->listing->seller, 'action' => route('rentals.review', $rental), 'noun' => 'rental'])
            </div>

            <aside class="plate order-first h-fit px-5 py-5 lg:order-none" aria-labelledby="status-title">
                <h2 id="status-title" class="text-sm font-semibold text-ink-soft">Status</h2>
                <x-rental-status :status="$status" class="mt-2 text-base" />

                @if ($refunded)
                    <p class="mt-4 rounded-[var(--radius-control)] border-2 border-ink bg-marigold/30 px-3 py-2 text-sm font-semibold">This booking was cancelled. {{ $total }} went back to {{ $isOwner ? "the renter's" : 'your' }} wallet.</p>
                @elseif ($status === RentalStatus::PendingPayment)
                    <p class="mt-4 text-sm text-ink-soft">The payment hasn't finished yet. The dates are held for {{ config('campustrade.checkout_hold_minutes') }} minutes.</p>
                @elseif ($status === RentalStatus::Cancelled)
                    <p class="mt-4 text-sm text-ink-soft">The payment didn't go through, so nothing was charged and the dates are free again.</p>
                    @unless ($isOwner)
                        <a href="{{ route('rentals.create', $rental->listing) }}" class="btn-paint btn-marigold mt-4 w-full">Book again</a>
                    @endunless
                @elseif ($status === RentalStatus::Confirmed)
                    <p class="mt-4 text-sm text-ink-soft">
                        {{ $isOwner ? 'Hand the item over on '.$rental->start_date->format('j M').'.' : 'Pick the item up on '.$rental->start_date->format('j M').' and bring it back by '.$rental->end_date->format('j M').'.' }}
                    </p>
                @endif

                {{-- F12: pick-up and return actions are added here. --}}
                @includeIf('rentals.partials.actions')
            </aside>
        </div>
    </section>
</x-site-layout>
