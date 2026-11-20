@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'anim-fade flex items-start gap-2 rounded-[var(--radius-control)] border-2 border-ink bg-field px-3 py-2.5 text-sm font-semibold text-white']) }} role="status">
        <x-icon name="shield" class="size-5 shrink-0" />{{ $status }}
    </div>
@endif
