{{-- F13 one session: the service, when it is, what was paid, the video room, and cancel / finish. --}}
@php
    use App\Enums\ServiceBookingStatus;
    $listing = $booking->slot->listing;
    $cover = $listing->images->first();
    $status = $booking->status;
    $cutoff = (int) config('campustrade.service_cancel_cutoff_hours');
    $early = (int) config('campustrade.service_join_early_minutes');
@endphp
<x-site-layout :title="'Session: '.$listing->title">
    <section id="session" class="mx-auto max-w-5xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="session-title">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 id="session-title" class="sign-paint text-4xl md:text-5xl">Session</h1>
                <p class="mt-3 text-ink-soft">
                    {{ $isProvider ? 'Booked by '.$booking->student->name : 'With '.$listing->seller->name }}
                    · booked {{ $booking->created_at->format('j M Y') }}
                </p>
            </div>
            <a href="{{ route('service-bookings.index', $isProvider ? ['tab' => 'providing'] : []) }}" class="link-paint font-semibold text-cobalt underline">All sessions</a>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="flex flex-col gap-6">
            <div class="plate h-fit overflow-hidden">
                <div class="ornament-band h-3 border-t-0" aria-hidden="true"></div>
                <div class="flex items-center gap-4 px-5 py-4">
                    <div class="size-16 shrink-0 overflow-hidden rounded-[var(--radius-control)] border-2 border-ink skeleton-tin" aria-hidden="true">
                        @if ($cover)
                            <img src="{{ $cover->url() }}" alt="" class="size-full object-cover" style="{{ $cover->cropStyle() }}" loading="lazy">
                        @endif
                    </div>
                    <a href="{{ route('listings.show', $listing) }}" class="min-w-0 flex-1 font-semibold transition-colors duration-300 hover:text-[#8a6200]">{{ $listing->title }}</a>
                </div>
                <dl class="numerals grid grid-cols-[minmax(0,1fr)_auto] gap-x-4 gap-y-2 border-t-2 border-dashed border-tin-deep px-5 py-4 text-sm">
                    <dt class="font-semibold text-ink-soft">Day</dt>
                    <dd class="text-right">{{ $booking->starts_at->format('l j M Y') }}</dd>
                    <dt class="font-semibold text-ink-soft">Time</dt>
                    <dd class="text-right">{{ $booking->slot->timeRange() }}</dd>
                    @if ($listing->pickup_location)
                        <dt class="font-semibold text-ink-soft">In person at</dt>
                        <dd class="text-right">{{ $listing->pickup_location }}</dd>
                    @endif
                </dl>
                <div class="flex items-baseline justify-between border-t-2 border-ink bg-tin px-5 py-3">
                    <span class="font-bold">{{ $booking->awaitsPayment() ? 'To pay' : ($booking->payment ? 'Paid' : 'Price') }}</span>
                    <span class="numerals text-xl font-extrabold">{{ $price }}</span>
                </div>
            </div>

            {{-- F18: the student rates the provider once the session took place; both sides see the review --}}
            @include('reviews.panel', ['reviewable' => $booking, 'reviewerId' => $booking->student_id, 'reviewed' => $listing->seller, 'action' => route('service-bookings.review', $booking), 'noun' => 'session'])
            </div>

            <aside class="plate order-first h-fit px-5 py-5 lg:order-none" aria-labelledby="status-title">
                <h2 id="status-title" class="text-sm font-semibold text-ink-soft">Status</h2>
                <x-service-booking-status :booking="$booking" class="mt-2 text-base" />

                @if ($refunded)
                    <p class="mt-4 rounded-[var(--radius-control)] border-2 border-ink bg-marigold/30 px-3 py-2 text-sm font-semibold">This session was cancelled. <span class="numerals">{{ $price }}</span> went back to {{ $isProvider ? "the student's" : 'your' }} wallet.</p>
                @elseif ($booking->awaitsPayment())
                    <p class="mt-4 text-sm text-ink-soft">The payment hasn't finished yet. The session is held for {{ config('campustrade.checkout_hold_minutes') }} minutes.</p>
                @elseif ($status === ServiceBookingStatus::Cancelled && $booking->meeting_url === null)
                    <p class="mt-4 text-sm text-ink-soft">The payment didn't go through, so nothing was charged and the session is free again.</p>
                    @unless ($isProvider)
                        <a href="{{ route('service-bookings.create', $listing) }}" class="btn-paint btn-marigold mt-4 w-full">Book again</a>
                    @endunless
                @elseif ($status === ServiceBookingStatus::Cancelled)
                    <p class="mt-4 text-sm text-ink-soft">Cancelled on {{ $booking->cancelled_at?->format('j M, g:i A') }}.</p>
                @elseif ($status === ServiceBookingStatus::Completed)
                    <p class="mt-4 text-sm text-ink-soft">This session took place.</p>
                @elseif ($status === ServiceBookingStatus::NoShow)
                    <p class="mt-4 text-sm text-ink-soft">The student did not turn up, so the session was closed.</p>
                @else
                    {{-- Booked: video room, cancel, finish. --}}
                    @can('join', $booking)
                        <a href="{{ route('service-bookings.room', $booking) }}" class="btn-paint btn-marigold mt-5 w-full">Join video session <x-icon name="arrow-right" /></a>
                    @elseif ($booking->starts_at->isFuture())
                        <p class="mt-4 text-sm text-ink-soft">The video room opens here {{ $early }} minutes before the session starts.</p>
                    @endcan

                    @can('finish', $booking)
                        <form method="POST" action="{{ route('service-bookings.finish', $booking) }}" class="mt-5 flex flex-col gap-2 border-t-2 border-dashed border-tin-deep pt-4">
                            @csrf
                            <p class="text-sm font-semibold">How did the session go?</p>
                            <button type="submit" name="outcome" value="completed" class="btn-paint btn-rani w-full">Session completed</button>
                            <button type="submit" name="outcome" value="no_show" class="btn-paint btn-plate w-full">Student didn't turn up</button>
                        </form>
                    @endcan

                    @can('cancel', $booking)
                        <div x-data="{ asking: false }" class="mt-5 border-t-2 border-dashed border-tin-deep pt-4 text-center">
                            <button type="button" class="link-paint link-paint-danger text-sm font-semibold text-danger underline underline-offset-4" x-show="!asking" @click="asking = true; $nextTick(() => $refs.confirm.focus())">Cancel booking</button>
                            <form method="POST" action="{{ route('service-bookings.cancel', $booking) }}" x-show="asking" x-cloak class="anim-pop flex flex-col gap-2 text-left">
                                @csrf
                                <p class="text-sm">Cancel this session? The slot opens up for another student{{ $booking->payment ? ' and the payment is refunded' : '' }}.</p>
                                <button type="submit" x-ref="confirm" class="btn-paint w-full bg-danger text-white">Yes, cancel</button>
                                <button type="button" class="link-paint self-center text-sm font-semibold text-cobalt underline" @click="asking = false">Keep it</button>
                            </form>
                        </div>
                        <p class="mt-3 text-xs text-ink-soft">Cancelling closes {{ $cutoff }} hours before the start.</p>
                    @elseif ($booking->starts_at->isFuture())
                        <p class="mt-4 rounded-[var(--radius-control)] border-2 border-ink bg-tin px-3 py-2 text-sm">Less than {{ $cutoff }} hours to go, so this session can't be cancelled any more.</p>
                    @endcan
                @endif
            </aside>
        </div>
    </section>
</x-site-layout>
