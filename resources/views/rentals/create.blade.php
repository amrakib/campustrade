{{-- F11 booking form: pick the dates, see the price add up (daily rate x days + deposit), then pay. --}}
@php
    use App\Services\CartSummary;
    $cover = $listing->images->first();
    $rate = CartSummary::poisha($listing->daily_rate);
    $depositPoisha = CartSummary::poisha($listing->deposit_amount);
@endphp
<x-site-layout :title="'Rent '.$listing->title">
    <section id="rent" class="mx-auto max-w-3xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="rent-title"
             x-data="{
                 start: @js(old('start_date', '')), end: @js(old('end_date', '')),
                 rate: {{ $rate }}, deposit: {{ $depositPoisha }},
                 get days() {
                     if (!this.start || !this.end) return 0;
                     const d = Math.round((new Date(this.end) - new Date(this.start)) / 86400000) + 1;
                     return d > 0 ? d : 0;
                 },
                 money(p) { return 'Tk ' + (p / 100).toLocaleString('en-US', { minimumFractionDigits: p % 100 ? 2 : 0, maximumFractionDigits: 2 }); },
             }">
        <a href="{{ route('listings.show', $listing) }}" class="link-paint mb-6 inline-flex items-center gap-1.5 font-semibold text-cobalt underline">
            <x-icon name="arrow-right" class="size-4 rotate-180" />Back to the listing
        </a>
        <h1 id="rent-title" class="sign-paint text-4xl md:text-5xl">Choose your dates</h1>


        <div class="plate mt-8 overflow-hidden">
            <div class="flex items-center gap-4 border-b-2 border-dashed border-tin-deep px-5 py-4">
                <div class="size-16 shrink-0 overflow-hidden rounded-[var(--radius-control)] border-2 border-ink skeleton-tin" aria-hidden="true">
                    @if ($cover)
                        <img src="{{ $cover->url() }}" alt="" class="size-full object-cover" style="{{ $cover->cropStyle() }}">
                    @endif
                </div>
                <div class="min-w-0">
                    <p class="truncate font-bold">{{ $listing->title }}</p>
                    <p class="numerals text-sm text-ink-soft">
                        {{ CartSummary::moneyFromDecimal($listing->daily_rate) }} per day · {{ CartSummary::moneyFromDecimal($listing->deposit_amount) }} refundable deposit
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route('rentals.store', $listing) }}" class="flex flex-col gap-5 px-5 py-5" x-data="{ busy: false }" @submit="busy = true">
                @csrf

                @if ($booked->isNotEmpty())
                    <div class="rounded-[var(--radius-control)] border-2 border-ink bg-tin px-3.5 py-3 text-sm">
                        <p class="font-semibold">Already booked</p>
                        <ul class="numerals mt-1 flex flex-wrap gap-x-4 gap-y-1">
                            @foreach ($booked as $range)
                                <li>{{ $range->start_date->format('j M') }} – {{ $range->end_date->format('j M Y') }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="start_date" class="mb-1 block text-sm font-semibold">Pick up on</label>
                        <input id="start_date" type="date" name="start_date" x-model="start" required min="{{ today()->toDateString() }}"
                               aria-invalid="{{ $errors->has('start_date') ? 'true' : 'false' }}" @error('start_date') aria-describedby="start-date-error" @enderror
                               class="numerals h-11 w-full rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 focus:border-ink focus:shadow-[0_0_0_3px_var(--color-cobalt)] focus:outline-none focus:ring-0 aria-[invalid=true]:border-danger">
                        <x-input-error id="start-date-error" :messages="$errors->get('start_date')" />
                    </div>
                    <div>
                        <label for="end_date" class="mb-1 block text-sm font-semibold">Return on</label>
                        <input id="end_date" type="date" name="end_date" x-model="end" required :min="start || '{{ today()->toDateString() }}'"
                               aria-invalid="{{ $errors->has('end_date') ? 'true' : 'false' }}" @error('end_date') aria-describedby="end-date-error" @enderror
                               class="numerals h-11 w-full rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 focus:border-ink focus:shadow-[0_0_0_3px_var(--color-cobalt)] focus:outline-none focus:ring-0 aria-[invalid=true]:border-danger">
                        <x-input-error id="end-date-error" :messages="$errors->get('end_date')" />
                    </div>
                </div>
                <p class="text-xs text-ink-soft">Both days count: picking up on the 1st and returning on the 3rd is 3 days. Up to {{ $maxDays }} days.</p>
                <x-input-error :messages="$errors->get('listing')" />

                {{-- The server works out the real amount again; this is only a preview. --}}
                <dl class="numerals grid grid-cols-[minmax(0,1fr)_auto] gap-x-4 gap-y-1.5 border-t-2 border-dashed border-tin-deep pt-4 text-sm" x-show="days > 0" x-cloak>
                    <dt><span x-text="days"></span> <span x-text="days === 1 ? 'day' : 'days'"></span> × <span x-text="money(rate)"></span></dt>
                    <dd class="text-right font-semibold" x-text="money(days * rate)"></dd>
                    <dt>Refundable deposit</dt>
                    <dd class="text-right font-semibold" x-text="money(deposit)"></dd>
                    <dt class="text-base font-bold">Pay now</dt>
                    <dd class="text-right text-xl font-extrabold" x-text="money(days * rate + deposit)"></dd>
                </dl>

                <button type="submit" class="btn-paint btn-marigold w-full" :disabled="busy">Book and pay <x-icon name="arrow-right" /></button>
                <p class="text-xs text-ink-soft">Your dates are held for {{ config('campustrade.checkout_hold_minutes') }} minutes while you pay. You get the deposit back when the item is returned on time and undamaged.</p>
            </form>
        </div>
    </section>
</x-site-layout>
