@props(['messages'])

@if ($messages)
    {{-- A short nudge draws the eye to the field that needs fixing (skipped with reduced motion). --}}
    <ul {{ $attributes->merge(['class' => 'anim-nudge mt-2 space-y-1 text-sm font-semibold text-danger']) }} role="alert">
        @foreach ((array) $messages as $message)
            <li class="flex items-start gap-1.5"><x-icon name="alert" class="mt-0.5 size-4 shrink-0" />{{ $message }}</li>
        @endforeach
    </ul>
@endif
