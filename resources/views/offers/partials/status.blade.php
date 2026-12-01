{{-- F9: an offer's state as a painted badge. Expired offers read "Expired" even before the scheduler marks them. --}}
@php
    use App\Enums\OfferStatus;

    $state = in_array($offer->status, [OfferStatus::Pending, OfferStatus::Countered, OfferStatus::Accepted], true) && $offer->expires_at->isPast()
        ? OfferStatus::Expired : $offer->status;
    [$label, $paint] = match ($state) {
        OfferStatus::Pending => ['Waiting for the seller', 'bg-tin text-ink'],
        OfferStatus::Countered => ['Seller countered', 'bg-marigold text-ink'],
        OfferStatus::Accepted => ['Accepted', 'bg-field text-white'],
        OfferStatus::Used => ['Bought', 'bg-ink text-white'],
        OfferStatus::Rejected => ['Declined', 'bg-plate text-ink-soft'],
        OfferStatus::Withdrawn => ['Withdrawn', 'bg-plate text-ink-soft'],
        OfferStatus::Expired => ['Expired', 'bg-plate text-ink-soft'],
    };
@endphp
<span class="inline-flex shrink-0 items-center rounded-full border-2 border-ink px-2.5 py-0.5 text-xs font-bold {{ $paint }}">{{ $label }}</span>
