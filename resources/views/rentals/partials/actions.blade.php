{{-- F11/F12, in the status box: what happens next, the owner's "picked up" button, and cancelling before that. --}}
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

@can('cancel', $rental)
    <div x-data="{ asking: false }" class="mt-5 border-t-2 border-dashed border-tin-deep pt-4 text-center">
        <button type="button" class="link-paint link-paint-danger text-sm font-semibold text-danger underline underline-offset-4" x-show="!asking" @click="asking = true; $nextTick(() => $refs.confirm.focus())">Cancel rental</button>
        <form method="POST" action="{{ route('rentals.cancel', $rental) }}" x-show="asking" x-cloak class="anim-pop flex flex-col gap-2 text-left">
            @csrf
            <p class="text-sm">Cancel this rental? {{ $isOwner ? 'The renter gets' : 'You get' }} the rent and the deposit back, and the dates are free for someone else.</p>
            <button type="submit" x-ref="confirm" class="btn-paint w-full bg-danger text-white">Yes, cancel</button>
            <button type="button" class="link-paint self-center text-sm font-semibold text-cobalt underline" @click="asking = false">Keep it</button>
        </form>
    </div>
@endcan
