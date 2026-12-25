{{-- F19: report a listing or a student. $type is "listing" or "user"; $target is the model; $reasons maps value → label. --}}
@php
    $field = 'block w-full rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 py-2.5 leading-relaxed text-ink focus:border-ink focus:outline-none focus:ring-0 focus:shadow-[0_0_0_3px_var(--color-cobalt)] aria-[invalid=true]:border-danger';
    $what = $type === 'listing' ? '"'.$target->title.'"' : Str::of($target->name)->before(' ');
@endphp
<x-site-layout title="Report">
    <section class="mx-auto max-w-xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="report-title">
        <h1 id="report-title" class="sign-paint text-4xl md:text-5xl">Report {{ $type === 'listing' ? 'a listing' : 'a student' }}</h1>
        <p class="mt-3 text-ink-soft">You are reporting <strong class="text-ink">{{ $what }}</strong>. Moderators read every report. The student isn't told who reported them.</p>

        <form method="POST" action="{{ route('reports.store') }}" class="plate mt-6 flex flex-col gap-5 px-5 py-6">
            @csrf
            <input type="hidden" name="type" value="{{ $type }}">
            <input type="hidden" name="id" value="{{ $target->id }}">

            <fieldset>
                <legend class="mb-2 text-sm font-semibold">What's the problem?</legend>
                <div class="flex flex-col gap-2">
                    @foreach ($reasons as $value => $label)
                        <label class="flex cursor-pointer items-center gap-3 rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 py-2.5 font-semibold has-[:checked]:bg-marigold/40 has-[:focus-visible]:shadow-[0_0_0_3px_var(--color-cobalt)]">
                            <input type="radio" name="reason" value="{{ $value }}" class="size-4 accent-black" @checked(old('reason') === $value) required>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('reason')" />
            </fieldset>

            <div>
                <label for="report-details" class="mb-1 block text-sm font-semibold">Details <span class="font-normal text-ink-soft">(required for "Other")</span></label>
                <textarea id="report-details" name="details" rows="4" maxlength="500" aria-invalid="{{ $errors->has('details') ? 'true' : 'false' }}" class="{{ $field }}">{{ old('details') }}</textarea>
                <x-input-error :messages="$errors->get('details')" />
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <button type="submit" class="btn-paint btn-rani">Send report</button>
                <a href="{{ url()->previous() }}" class="link-paint font-semibold text-cobalt underline">Cancel</a>
            </div>
        </form>
    </section>
</x-site-layout>
