{{-- F9: how many offers wait on me (counted in AppServiceProvider). --}}
@if (($offersWaiting ?? 0) > 0)
    <span class="numerals grid min-w-5 place-items-center rounded-full border-2 border-ink bg-marigold px-1 text-xs font-extrabold leading-4 text-ink" aria-hidden="true">{{ $offersWaiting }}</span>
    <span class="sr-only">, {{ $offersWaiting }} {{ \Illuminate\Support\Str::plural('offer', $offersWaiting) }} waiting for you</span>
@endif
