{{-- A navbar count bubble. $label is "one|many", e.g. "new match|new matches" (counts come from AppServiceProvider). --}}
@if (($count ?? 0) > 0)
    <span class="numerals grid min-w-5 place-items-center rounded-full border-2 border-ink bg-marigold px-1 text-xs font-extrabold leading-4 text-ink" aria-hidden="true">{{ $count }}</span>
    <span class="sr-only">, {{ $count }} {{ trans_choice($label, $count) }}</span>
@endif
