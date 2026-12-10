@props(['status'])
{{-- F11 / F12: a painted status badge for a rental, in the same style as the order badge. --}}
@php
    $tone = match ($status) {
        \App\Enums\RentalStatus::PendingPayment => 'bg-tin text-ink',
        \App\Enums\RentalStatus::Confirmed => 'bg-cobalt text-white',
        \App\Enums\RentalStatus::Active => 'bg-marigold text-ink',
        \App\Enums\RentalStatus::Returned => 'bg-ink text-marigold',
        \App\Enums\RentalStatus::Cancelled => 'bg-tin-deep text-ink-soft line-through',
    };
    $word = match ($status) {
        \App\Enums\RentalStatus::PendingPayment => 'Waiting for payment',
        \App\Enums\RentalStatus::Confirmed => 'Booked',
        \App\Enums\RentalStatus::Active => 'Picked up',
        \App\Enums\RentalStatus::Returned => 'Returned',
        \App\Enums\RentalStatus::Cancelled => 'Cancelled',
    };
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full border-2 border-ink px-3 py-0.5 text-sm font-bold $tone"]) }}>{{ $word }}</span>
