{{--
    F12, under the rental summary. While the item is out, the owner gets the return form with a live
    preview (the server works the real numbers out again). Once returned, both students see the settlement.
--}}
@php
    use App\Enums\RentalStatus;
    use App\Services\CartSummary;
    $field = 'h-11 w-full rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 focus:border-ink focus:shadow-[0_0_0_3px_var(--color-cobalt)] focus:outline-none focus:ring-0 aria-[invalid=true]:border-danger';
@endphp

@can('settle', $rental)
    <div class="plate px-5 py-5" id="return"
         x-data="{
             returned: @js(old('returned_on', today()->toDateString())),
             damage: @js(old('damage_fee', '')),
             due: @js($rental->end_date->toDateString()),
             rate: {{ CartSummary::poisha($rental->daily_rate) }},
             deposit: {{ CartSummary::poisha($rental->deposit_amount) }},
             busy: false,
             get lateDays() { const d = Math.round((new Date(this.returned) - new Date(this.due)) / 86400000); return d > 0 ? d : 0; },
             get lateFee() { return this.lateDays * this.rate; },
             get damageFee() { const n = Math.round(parseFloat(this.damage) * 100); return n > 0 ? n : 0; },
             get refund() { return Math.max(0, this.deposit - this.lateFee - this.damageFee); },
             get owed() { return Math.max(0, this.lateFee + this.damageFee - this.deposit); },
             money(p) { return 'Tk ' + (p / 100).toLocaleString('en-US', { minimumFractionDigits: p % 100 ? 2 : 0, maximumFractionDigits: 2 }); },
         }">
        <h2 class="text-lg font-bold">Check the item back in</h2>
        <p class="mt-1 text-sm text-ink-soft">Fill this in when you have the item back. Fees come out of the deposit; the rest is refunded to {{ Str::of($rental->renter->name)->before(' ') }}.</p>

        <form method="POST" action="{{ route('rentals.return', $rental) }}" class="mt-4 flex flex-col gap-4" @submit="busy = true">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="returned_on" class="mb-1 block text-sm font-semibold">Returned on</label>
                    <input id="returned_on" type="date" name="returned_on" x-model="returned" required
                           min="{{ ($rental->picked_up_at ?? $rental->start_date)->toDateString() }}" max="{{ today()->toDateString() }}"
                           aria-invalid="{{ $errors->has('returned_on') ? 'true' : 'false' }}" @error('returned_on') aria-describedby="returned-on-error" @enderror
                           class="numerals {{ $field }}">
                    <x-input-error id="returned-on-error" :messages="$errors->get('returned_on')" />
                </div>
                <div>
                    <label for="damage_fee" class="mb-1 block text-sm font-semibold">Damage fee in Tk (optional)</label>
                    <input id="damage_fee" type="number" name="damage_fee" x-model="damage" min="0" step="0.01" inputmode="decimal" placeholder="0"
                           aria-invalid="{{ $errors->has('damage_fee') ? 'true' : 'false' }}" @error('damage_fee') aria-describedby="damage-fee-error" @enderror
                           class="numerals {{ $field }}">
                    <x-input-error id="damage-fee-error" :messages="$errors->get('damage_fee')" />
                </div>
            </div>
            <div x-show="damageFee > 0 || {{ $errors->has('damage_notes') ? 'true' : 'false' }}" x-cloak>
                <label for="damage_notes" class="mb-1 block text-sm font-semibold">What was damaged?</label>
                <textarea id="damage_notes" name="damage_notes" rows="2" maxlength="500"
                          aria-invalid="{{ $errors->has('damage_notes') ? 'true' : 'false' }}" @error('damage_notes') aria-describedby="damage-notes-error" @enderror
                          class="w-full rounded-[var(--radius-control)] border-2 border-ink aria-[invalid=true]:border-danger">{{ old('damage_notes') }}</textarea>
                <x-input-error id="damage-notes-error" :messages="$errors->get('damage_notes')" />
            </div>

            <dl class="numerals grid grid-cols-[minmax(0,1fr)_auto] gap-x-4 gap-y-1.5 border-t-2 border-dashed border-tin-deep pt-4 text-sm">
                <dt>Deposit held</dt>
                <dd class="text-right font-semibold" x-text="money(deposit)"></dd>
                <dt>Late fee (<span x-text="lateDays"></span> <span x-text="lateDays === 1 ? 'day' : 'days'"></span> × <span x-text="money(rate)"></span>)</dt>
                <dd class="text-right font-semibold" x-text="'− ' + money(lateFee)"></dd>
                <dt>Damage fee</dt>
                <dd class="text-right font-semibold" x-text="'− ' + money(damageFee)"></dd>
                <dt class="text-base font-bold">Refund to renter</dt>
                <dd class="text-right text-xl font-extrabold" x-text="money(refund)"></dd>
            </dl>
            <p class="text-sm font-semibold text-danger" x-show="owed > 0" x-cloak>
                The fees are <span x-text="money(owed)"></span> more than the deposit. The refund is Tk 0 and the renter still owes you that amount.
            </p>

            <button type="submit" class="btn-paint btn-marigold w-full" :disabled="busy">Confirm return and settle deposit</button>
            <p class="text-xs text-ink-soft">This can't be changed afterwards.</p>
        </form>
    </div>
@endcan

@if ($rental->status === RentalStatus::Returned)
    @php
        $sum = $rental->settlementFor($rental->returned_at, CartSummary::poisha($rental->damage_fee));
    @endphp
    <div class="plate overflow-hidden" id="settlement">
        <div class="px-5 pt-5">
            <h2 class="text-lg font-bold">Deposit settlement</h2>
            <p class="mt-1 text-sm text-ink-soft">
                Returned on <time datetime="{{ $rental->returned_at->toDateString() }}">{{ $rental->returned_at->format('D j M Y') }}</time>
                · {{ $rental->late_days === 0 ? 'on time' : $rental->late_days.' '.Str::plural('day', $rental->late_days).' late' }}
            </p>
        </div>
        <dl class="numerals grid grid-cols-[minmax(0,1fr)_auto] gap-x-4 gap-y-2 px-5 py-4 text-sm">
            <dt>Deposit held</dt>
            <dd class="text-right font-semibold">{{ CartSummary::moneyFromDecimal($rental->deposit_amount) }}</dd>
            <dt>Late fee ({{ $rental->late_days }} {{ Str::plural('day', $rental->late_days) }} × {{ CartSummary::moneyFromDecimal($rental->daily_rate) }})</dt>
            <dd class="text-right font-semibold">− {{ CartSummary::moneyFromDecimal($rental->late_fee) }}</dd>
            <dt>Damage fee</dt>
            <dd class="text-right font-semibold">− {{ CartSummary::moneyFromDecimal($rental->damage_fee) }}</dd>
        </dl>
        @if ($rental->damage_notes)
            <p class="border-t-2 border-dashed border-tin-deep px-5 py-3 text-sm"><span class="font-semibold">Damage:</span> {{ $rental->damage_notes }}</p>
        @endif
        <div class="flex items-baseline justify-between border-t-2 border-ink bg-tin px-5 py-3">
            <span class="font-bold">{{ $isOwner ? 'Refunded to renter' : 'Refunded to you' }}</span>
            <span class="numerals text-xl font-extrabold">{{ CartSummary::moneyFromDecimal($rental->deposit_refund) }}</span>
        </div>
        @if ($sum['owed'] > 0)
            <p class="border-t-2 border-ink px-5 py-3 text-sm font-semibold text-danger">
                The fees were {{ CartSummary::money($sum['owed']) }} more than the deposit. {{ $isOwner ? 'The renter still owes you that amount.' : 'You still owe the owner that amount.' }}
            </p>
        @endif
    </div>
@endif
