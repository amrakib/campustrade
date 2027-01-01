{{-- F13 provider's timetable: the weekly slots of one service listing. Add a slot, or remove one. --}}
@php $field = 'numerals h-11 w-full rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 focus:border-ink focus:shadow-[0_0_0_3px_var(--color-cobalt)] focus:outline-none focus:ring-0 aria-[invalid=true]:border-danger'; @endphp
<x-site-layout :title="'Weekly slots: '.$listing->title">
    <section id="slots" class="mx-auto max-w-3xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="slots-title">
        <a href="{{ route('listings.show', $listing) }}" class="link-paint mb-6 inline-flex items-center gap-1.5 font-semibold text-cobalt underline">
            <x-icon name="arrow-right" class="size-4 rotate-180" />Back to the listing
        </a>
        <h1 id="slots-title" class="sign-paint text-4xl md:text-5xl">Weekly slots</h1>
        <p class="mt-3 text-ink-soft">{{ $listing->title }} · each slot repeats every week and one student can book each session.</p>

        <div class="plate mt-8 overflow-hidden">
            <div class="ornament-band h-3 border-t-0" aria-hidden="true"></div>
            @if ($slots->isEmpty())
                <p class="px-5 py-8 text-center text-ink-soft">No slots yet. Students can't book this service until you add one.</p>
            @else
                <ul class="divide-y-2 divide-dashed divide-tin-deep">
                    @foreach ($slots as $slot)
                        <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3.5">
                            <p class="min-w-0 flex-1"><span class="font-bold">{{ $slot->dayName() }}</span> <span class="numerals text-ink-soft">{{ $slot->timeRange() }}</span></p>
                            <form method="POST" action="{{ route('service-slots.destroy', $slot) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="link-paint link-paint-danger text-sm font-semibold text-danger underline underline-offset-4" aria-label="Remove the {{ $slot->dayName() }} {{ $slot->timeRange() }} slot">Remove</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <form method="POST" action="{{ route('service-slots.store', $listing) }}" class="plate mt-6 flex flex-col gap-4 px-5 py-5" aria-labelledby="add-slot-title">
            @csrf
            <h2 id="add-slot-title" class="text-xl font-extrabold">Add a slot</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="day_of_week" class="mb-1 block text-sm font-semibold">Day</label>
                    <select id="day_of_week" name="day_of_week" required class="{{ $field }}" aria-invalid="{{ $errors->has('day_of_week') ? 'true' : 'false' }}">
                        @foreach ($days as $number => $name)
                            <option value="{{ $number }}" @selected((string) old('day_of_week') === (string) $number)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="start_time" class="mb-1 block text-sm font-semibold">Starts</label>
                    <input id="start_time" type="time" name="start_time" value="{{ old('start_time') }}" required class="{{ $field }}"
                           aria-invalid="{{ $errors->has('start_time') ? 'true' : 'false' }}" @error('start_time') aria-describedby="start-time-error" @enderror>
                </div>
                <div>
                    <label for="end_time" class="mb-1 block text-sm font-semibold">Ends</label>
                    <input id="end_time" type="time" name="end_time" value="{{ old('end_time') }}" required class="{{ $field }}"
                           aria-invalid="{{ $errors->has('end_time') ? 'true' : 'false' }}" @error('end_time') aria-describedby="end-time-error" @enderror>
                </div>
            </div>
            <x-input-error :messages="$errors->get('day_of_week')" />
            <x-input-error id="start-time-error" :messages="$errors->get('start_time')" />
            <x-input-error id="end-time-error" :messages="$errors->get('end_time')" />
            <button type="submit" class="btn-paint btn-marigold w-full sm:w-fit"><x-icon name="plus" class="size-5" /> Add slot</button>
        </form>

        <p class="mt-6 text-sm text-ink-soft">Bookings of your services are under <a href="{{ route('service-bookings.index', ['tab' => 'providing']) }}" class="link-paint font-semibold text-cobalt underline">Sessions</a>.</p>
    </section>
</x-site-layout>
