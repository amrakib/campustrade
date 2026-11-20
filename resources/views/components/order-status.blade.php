@props(['status'])
{{-- F8: a painted status badge. Colour follows how far along the order is; the word carries the meaning. --}}
@php
    $tone = match ($status) {
        \App\Enums\OrderStatus::Placed => 'bg-marigold text-ink',
        \App\Enums\OrderStatus::Confirmed => 'bg-cobalt text-white',
        \App\Enums\OrderStatus::HandedOver => 'bg-field text-field-ink',
        \App\Enums\OrderStatus::Completed => 'bg-ink text-marigold',
        \App\Enums\OrderStatus::Cancelled => 'bg-tin-deep text-ink-soft line-through',
        default => 'bg-tin text-ink',
    };
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full border-2 border-ink px-3 py-0.5 text-sm font-bold $tone"]) }}>{{ $status->label() }}</span>
