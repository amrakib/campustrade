{{-- F19: the moderation queue. --}}
<x-site-layout title="Reports">
    <section class="mx-auto max-w-5xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="reports-title">
        <h1 id="reports-title" class="sign-paint mb-6 text-4xl md:text-5xl">Moderation</h1>
        @include('admin.partials.nav', ['current' => 'reports'])

        <nav class="mb-4 flex gap-2" aria-label="Report lists">
            <a href="{{ route('admin.reports.index') }}" class="chip" @if ($filter === 'open') aria-current="true" @endif>Open</a>
            <a href="{{ route('admin.reports.index', ['filter' => 'all']) }}" class="chip" @if ($filter === 'all') aria-current="true" @endif>All</a>
        </nav>

        @if ($reports->isEmpty())
            <div class="plate px-6 py-12 text-center"><p class="text-xl font-bold">{{ $filter === 'open' ? 'No open reports.' : 'No reports yet.' }}</p></div>
        @else
            <ul class="flex flex-col gap-3">
                @foreach ($reports as $report)
                    <li>
                        <a href="{{ route('admin.reports.show', $report) }}" class="plate block px-5 py-4 transition-colors duration-300 hover:bg-tin">
                            <p class="flex flex-wrap items-center justify-between gap-2">
                                @include('admin.partials.target', ['target' => $report->reportable])
                                <span class="inline-flex items-center rounded-full border-2 border-ink px-2.5 py-0.5 text-xs font-bold {{ $report->status === \App\Enums\ReportStatus::Open ? 'bg-marigold' : 'bg-tin' }}">{{ $report->status->label() }}</span>
                            </p>
                            <p class="mt-1 text-sm text-ink-soft">
                                {{ $report->reason->label() }} · reported by {{ Str::of($report->reporter->name)->before(' ') }} · {{ $report->created_at->diffForHumans() }}
                            </p>
                            @if ($report->details)<p class="mt-1 truncate text-sm">{{ $report->details }}</p>@endif
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-6">{{ $reports->links() }}</div>
        @endif
    </section>
</x-site-layout>
