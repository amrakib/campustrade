{{-- F12, in the status box: what happens next, and the owner's "picked up" button. --}}
@php
    use App\Enums\RentalStatus;
    use App\Services\CartSummary;
    $lateNow = $rental->status === RentalStatus::Active ? $rental->lateDaysOn(today()) : 0;
@endphp

@if ($rental->status === RentalStatus::Active)
    @if ($lateNow > 0)
        <p class="mt-4 rounded-[var(--radius-control)] border-2 border-danger bg-[#fff6f6] px-3 py-2 text-sm font-semibold text-danger" role="alert">
            {{ $lateNow }} {{ Str::plural('day', $lateNow) }} late. Late fee so far: {{ CartSummary::money($rental->settlementFor(today())['late_fee']) }}.
        </p>
    @else
        <p class="mt-4 text-sm text-ink-soft">
            Due back by {{ $rental->end_date->format('D j M') }}. Each late day costs {{ CartSummary::moneyFromDecimal($rental->daily_rate) }}, taken from the deposit.
        </p>
    @endif
@elseif ($rental->status === RentalStatus::Returned)
    <p class="mt-4 rounded-[var(--radius-control)] border-2 border-ink bg-tin px-3 py-2 text-sm font-semibold">
        Deposit refund: <span class="numerals">{{ CartSummary::moneyFromDecimal($rental->deposit_refund) }}</span>
    </p>
@endif

@can('pickUp', $rental)
    <form method="POST" action="{{ route('rentals.pick-up', $rental) }}" class="mt-5">
        @csrf
        <button type="submit" class="btn-paint btn-marigold w-full">Item picked up</button>
        <p class="mt-2 text-xs text-ink-soft">Press this when the renter has the item in their hands.</p>
    </form>
@elseif ($isOwner && $rental->status === RentalStatus::Confirmed)
    <p class="mt-4 text-xs text-ink-soft">You can mark it picked up from {{ $rental->start_date->format('j M') }}.</p>
@endif
