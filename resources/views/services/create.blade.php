{{-- F13 booking page: every session of the coming weeks. Taken ones are crossed out; pick one and pay. --}}
@php $cover = $listing->images->first(); @endphp
<x-site-layout :title="'Book '.$listing->title">
    <section id="book" class="mx-auto max-w-3xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="book-title">
        <a href="{{ route('listings.show', $listing) }}" class="link-paint mb-6 inline-flex items-center gap-1.5 font-semibold text-cobalt underline">
            <x-icon name="arrow-right" class="size-4 rotate-180" />Back to the listing
        </a>
        <h1 id="book-title" class="sign-paint text-4xl md:text-5xl">Pick a session</h1>

        <div class="plate mt-8 overflow-hidden">
            <div class="flex items-center gap-4 border-b-2 border-dashed border-tin-deep px-5 py-4">
                <div class="size-16 shrink-0 overflow-hidden rounded-[var(--radius-control)] border-2 border-ink skeleton-tin" aria-hidden="true">
                    @if ($cover)
                        <img src="{{ $cover->url() }}" alt="" class="size-full object-cover" style="{{ $cover->cropStyle() }}">
                    @endif
                </div>
                <div class="min-w-0">
                    <p class="truncate font-bold">{{ $listing->title }}</p>
                    <p class="numerals text-sm text-ink-soft">{{ $price }} per session · with {{ Str::of($listing->seller->name)->before(' ') }}</p>
                </div>
            </div>

            @if ($sessions->isEmpty())
                <p class="px-5 py-10 text-center text-ink-soft">No sessions are open for booking yet. Message the provider to ask when they are free.</p>
            @else
                <form method="POST" action="{{ route('service-bookings.store', $listing) }}" class="flex flex-col gap-5 px-5 py-5" x-data="{ busy: false }" @submit="busy = true">
                    @csrf
                    <fieldset class="flex flex-col gap-4">
                        <legend class="sr-only">Sessions</legend>
                        @foreach ($sessions as $day => $list)
                            <div>
                                <p class="mb-2 text-sm font-semibold">{{ \Illuminate\Support\Carbon::parse($day)->format('l j M') }}</p>
                                <ul class="flex flex-wrap gap-2">
                                    @foreach ($list as $s)
                                        <li>
                                            @if ($s['taken'])
                                                <span class="numerals inline-flex h-11 items-center rounded-full border-2 border-tin-deep bg-tin px-4 text-sm font-semibold text-ink-soft line-through" title="Already booked">{{ $s['time'] }}<span class="sr-only"> (already booked)</span></span>
                                            @else
                                                <label class="numerals inline-flex h-11 cursor-pointer items-center rounded-full border-2 border-ink bg-white px-4 text-sm font-semibold transition has-[:checked]:bg-marigold has-[:focus-visible]:shadow-[0_0_0_3px_var(--color-cobalt)]">
                                                    <input type="radio" name="session" value="{{ $s['value'] }}" class="sr-only" required @checked(old('session') === $s['value'])>
                                                    {{ $s['time'] }}
                                                </label>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </fieldset>
                    <x-input-error :messages="$errors->get('session')" />

                    <div class="flex items-baseline justify-between border-t-2 border-dashed border-tin-deep pt-4">
                        <span class="font-bold">Pay now</span>
                        <span class="numerals text-xl font-extrabold">{{ $price }}</span>
                    </div>
                    <button type="submit" class="btn-paint btn-marigold w-full" :disabled="busy">Book and pay <x-icon name="arrow-right" /></button>
                    <p class="text-xs text-ink-soft">
                        The session is held for {{ config('campustrade.checkout_hold_minutes') }} minutes while you pay.
                        You can cancel up to {{ config('campustrade.service_cancel_cutoff_hours') }} hours before it starts.
                    </p>
                </form>
            @endif
        </div>
    </section>
</x-site-layout>
