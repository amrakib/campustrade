{{-- F3: how many new listings match my wanted requests (counted in AppServiceProvider). --}}
@if (($wantedCount ?? 0) > 0)
    <span class="numerals grid min-w-5 place-items-center rounded-full border-2 border-ink bg-marigold px-1 text-xs font-extrabold leading-4 text-ink" aria-hidden="true">{{ $wantedCount }}</span>
    <span class="sr-only">, {{ $wantedCount }} new {{ \Illuminate\Support\Str::plural('match', $wantedCount) }}</span>
@endif
