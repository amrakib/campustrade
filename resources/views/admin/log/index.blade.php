{{-- F19: the audit log of every admin action, newest first. --}}
<x-site-layout title="Audit log">
    <section class="mx-auto max-w-4xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="log-title">
        <h1 id="log-title" class="sign-paint mb-6 text-4xl md:text-5xl">Moderation</h1>
        @include('admin.partials.nav', ['current' => 'log'])

        @if ($actions->isEmpty())
            <div class="plate px-6 py-12 text-center"><p class="text-xl font-bold">No admin actions yet.</p></div>
        @else
            <ul class="flex flex-col gap-3">
                @foreach ($actions as $action)
                    <li class="plate px-5 py-4">
                        <p class="flex flex-wrap items-baseline justify-between gap-2">
                            <span class="font-bold">{{ $action->action->label() }}</span>
                            <time class="text-sm text-ink-soft" datetime="{{ $action->created_at->toIso8601String() }}">{{ $action->created_at->format('j M Y, g:i a') }}</time>
                        </p>
                        <p class="mt-1 text-sm text-ink-soft">
                            By {{ $action->admin->name }} ·
                            @if ($action->target_type === 'listing') listing: {{ $action->target?->title ?? '#'.$action->target_id }}
                            @elseif ($action->target_type === 'user') student: {{ $action->target?->name ?? '#'.$action->target_id }}
                            @else {{ Str::headline($action->target_type) }} #{{ $action->target_id }}
                            @endif
                            @if ($action->report_id) · <a href="{{ route('admin.reports.show', $action->report_id) }}" class="link-paint font-semibold text-cobalt underline">report #{{ $action->report_id }}</a>@endif
                        </p>
                        @if ($action->note)<p class="mt-1 text-sm">{{ $action->note }}</p>@endif
                    </li>
                @endforeach
            </ul>
            <div class="mt-6">{{ $actions->links() }}</div>
        @endif
    </section>
</x-site-layout>
