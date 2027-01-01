@props(['booking'])
{{-- F13: a painted status badge for a service booking, in the same style as the rental badge. --}}
@php
    use App\Enums\ServiceBookingStatus;
    [$word, $tone] = match (true) {
        $booking->awaitsPayment() => ['Waiting for payment', 'bg-tin text-ink'],
        $booking->status === ServiceBookingStatus::Booked => ['Booked', 'bg-cobalt text-white'],
        $booking->status === ServiceBookingStatus::Completed => ['Completed', 'bg-ink text-marigold'],
        $booking->status === ServiceBookingStatus::NoShow => ['No-show', 'bg-marigold text-ink'],
        default => ['Cancelled', 'bg-tin-deep text-ink-soft line-through'],
    };
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full border-2 border-ink px-3 py-0.5 text-sm font-bold $tone"]) }}>{{ $word }}</span>
