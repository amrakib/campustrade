@props(['status'])
{{-- F1: a painted listing status badge. The word carries the meaning; hidden states are hatched, not faded. --}}
@php
    use App\Enums\ListingStatus;

    [$label, $tone] = match ($status) {
        ListingStatus::Active => ['On sale', 'bg-marigold text-ink'],
        ListingStatus::Reserved => ['Reserved', 'bg-cobalt text-white'],
        ListingStatus::Sold => ['Sold', 'bg-ink text-marigold'],
        ListingStatus::Withdrawn => ['Withdrawn', 'hatch-tin text-ink-soft'],
        ListingStatus::Expired => ['Expired', 'hatch-tin text-ink-soft'],
        ListingStatus::Removed => ['Removed', 'bg-plate text-danger line-through'],
    };
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center whitespace-nowrap rounded-full border-2 border-ink px-3 py-0.5 text-sm font-bold $tone"]) }}>{{ $label }}</span>
