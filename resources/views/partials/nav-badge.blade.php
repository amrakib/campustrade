{{--
    A navbar count bubble. $label is "one|many", e.g. "new match|new matches" (counts come from NavCounts).
    $key names the count, so live updates (resources/js/live.js) can change it without a reload; at 0 it stays hidden.
--}}
@php $count = (int) ($count ?? 0); @endphp
<span data-live-badge="{{ $key }}" data-label="{{ $label }}" class="contents" @if ($count < 1) hidden @endif>
    <span class="numerals grid min-w-5 place-items-center rounded-full border-2 border-ink bg-marigold px-1 text-xs font-extrabold leading-4 text-ink" aria-hidden="true">{{ $count }}</span>
    <span class="sr-only">@if ($count > 0), {{ $count }} {{ trans_choice($label, $count) }}@endif</span>
</span>
