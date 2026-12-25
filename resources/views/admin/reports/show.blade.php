{{-- F19: one report, its target and the decision form. --}}
@php
    $field = 'block w-full rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 py-2.5 leading-relaxed text-ink focus:border-ink focus:outline-none focus:ring-0 focus:shadow-[0_0_0_3px_var(--color-cobalt)] aria-[invalid=true]:border-danger';
    $isOpen = $report->status === \App\Enums\ReportStatus::Open;
    $isListing = $target instanceof \App\Models\Listing;
    $canRemove = $isListing && $target->status !== \App\Enums\ListingStatus::Removed;
    $canSuspend = $offender && ! $offender->isAdmin() && ! $offender->isSuspended();
    $choices = array_filter([
        'dismiss' => ['Dismiss', 'The report is not a problem. Nothing happens to the student.', true],
        'warn' => ['Warn the '.($isListing ? 'seller' : 'student'), 'Sends them your note as a warning.', (bool) $offender],
        'remove_listing' => ['Remove the listing', 'Takes it off the board. Only the owner can still see it.', $canRemove],
        'suspend' => ['Suspend the '.($isListing ? 'seller' : 'student'), 'They can no longer list or buy until you lift it.', $canSuspend],
    ], fn ($c) => $c[2]);
@endphp
<x-site-layout :title="'Report #'.$report->id">
    <section class="mx-auto max-w-3xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="report-title">
        <a href="{{ route('admin.reports.index') }}" class="link-paint text-sm font-semibold text-cobalt underline">All reports</a>
        <h1 id="report-title" class="sign-paint numerals mt-2 text-4xl md:text-5xl">Report #{{ $report->id }}</h1>
        @error('action')<x-input-error :messages="[$message]" class="mt-3" />@enderror

        <div class="plate mt-6 px-5 py-5">
            <p class="flex flex-wrap items-center justify-between gap-2">
                @include('admin.partials.target', ['target' => $target])
                <span class="inline-flex items-center rounded-full border-2 border-ink px-2.5 py-0.5 text-xs font-bold {{ $isOpen ? 'bg-marigold' : 'bg-tin' }}">{{ $report->status->label() }}</span>
            </p>
            <dl class="mt-3 grid grid-cols-[auto_minmax(0,1fr)] gap-x-4 gap-y-1.5 text-sm">
                <dt class="font-semibold text-ink-soft">Reason</dt><dd>{{ $report->reason->label() }}</dd>
                <dt class="font-semibold text-ink-soft">Reported by</dt><dd>{{ $report->reporter->name }}</dd>
                <dt class="font-semibold text-ink-soft">When</dt><dd>{{ $report->created_at->format('j M Y, g:i a') }}</dd>
                @if ($offender)<dt class="font-semibold text-ink-soft">Student</dt><dd>{{ $offender->name }} @if ($offender->isSuspended())<span class="font-bold text-danger">(suspended)</span>@endif</dd>@endif
            </dl>
            @if ($report->details)<p class="mt-3 whitespace-pre-line break-words rounded-[var(--radius-control)] border-2 border-ink bg-tin px-3 py-2">{{ $report->details }}</p>@endif
            @if ($isListing && $target->status !== \App\Enums\ListingStatus::Removed)
                <p class="mt-3 text-sm"><a href="{{ route('listings.show', $target) }}" class="link-paint font-semibold text-cobalt underline">Open the listing</a></p>
            @endif
        </div>

        @if ($isOpen)
            <form method="POST" action="{{ route('admin.reports.resolve', $report) }}" class="plate mt-6 flex flex-col gap-4 px-5 py-5">
                @csrf
                <fieldset>
                    <legend class="mb-2 text-lg font-bold">Your decision</legend>
                    <div class="flex flex-col gap-2">
                        @foreach ($choices as $value => [$label, $help])
                            <label class="flex cursor-pointer items-start gap-3 rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 py-2.5 has-[:checked]:bg-marigold/40 has-[:focus-visible]:shadow-[0_0_0_3px_var(--color-cobalt)]">
                                <input type="radio" name="action" value="{{ $value }}" class="mt-1 size-4 accent-black" @checked(old('action') === $value) required>
                                <span><span class="block font-bold">{{ $label }}</span><span class="block text-sm text-ink-soft">{{ $help }}</span></span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div>
                    <label for="note" class="mb-1 block text-sm font-semibold">Note <span class="font-normal text-ink-soft">(required unless you dismiss; the student sees it)</span></label>
                    <textarea id="note" name="note" rows="3" maxlength="500" aria-invalid="{{ $errors->has('note') ? 'true' : 'false' }}" class="{{ $field }}">{{ old('note') }}</textarea>
                    <x-input-error :messages="$errors->get('note')" />
                </div>
                @if ($sameTarget > 0)
                    <p class="text-sm text-ink-soft">{{ $sameTarget }} other open {{ Str::plural('report', $sameTarget) }} about the same {{ $isListing ? 'listing' : 'student' }} will be closed with this decision, and each is logged.</p>
                @endif
                <button type="submit" class="btn-paint btn-rani self-start">Apply decision</button>
            </form>
        @else
            <div class="plate mt-6 px-5 py-5">
                <h2 class="text-lg font-bold">Outcome</h2>
                <p class="mt-1 text-sm text-ink-soft">{{ $report->status->label() }} by {{ $report->resolver?->name ?? 'an admin' }} on {{ $report->resolved_at?->format('j M Y, g:i a') }}.</p>
            </div>
        @endif

        @if ($report->adminActions->isNotEmpty())
            <div class="plate mt-6 px-5 py-5">
                <h2 class="text-lg font-bold">Actions on this report</h2>
                <ul class="mt-3 flex flex-col gap-2 text-sm">
                    @foreach ($report->adminActions as $action)
                        <li><strong>{{ $action->action->label() }}</strong> by {{ $action->admin->name }}, {{ $action->created_at->format('j M Y, g:i a') }}@if ($action->note): {{ $action->note }}@endif</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>
</x-site-layout>
