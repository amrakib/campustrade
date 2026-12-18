{{-- F13 video session: the call runs inside this page. Only the two students of the booking get here. --}}
@php
    $listing = $booking->slot->listing;
    $name = rawurlencode('"'.Str::of(auth()->user()->name)->before(' ').'"');
    // Jitsi reads settings after the #: show our name and skip the "what's your name" screen.
    $src = $booking->meeting_url.'#userInfo.displayName='.$name.'&config.prejoinConfig.enabled=false';
@endphp
<x-site-layout :title="'Video session: '.$listing->title">
    <section id="room" class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8" aria-labelledby="room-title">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 id="room-title" class="text-2xl font-extrabold">{{ $listing->title }}</h1>
                <p class="numerals text-sm text-ink-soft">{{ $booking->starts_at->format('l j M') }} · {{ $booking->slot->timeRange() }}</p>
            </div>
            <a href="{{ route('service-bookings.show', $booking) }}" class="link-paint font-semibold text-cobalt underline">Leave the room</a>
        </div>

        <div class="plate overflow-hidden">
            <iframe src="{{ $src }}" title="Video session" allow="camera; microphone; fullscreen; display-capture; autoplay" referrerpolicy="no-referrer"
                    class="block h-[70dvh] min-h-[24rem] w-full bg-ink"></iframe>
        </div>
        <p class="mt-3 text-sm text-ink-soft">
            Allow the camera and microphone when your browser asks. If the video doesn't load,
            <a href="{{ $booking->meeting_url }}" target="_blank" rel="noopener noreferrer" class="link-paint font-semibold text-cobalt underline">open the session in a new tab</a>.
        </p>
    </section>
</x-site-layout>
