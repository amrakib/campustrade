@props(['listing', 'size' => 'card'])
{{--
    A listing as a white enamel plate. Pattern carries state:
    reserved = hazard tape, sold = painted stamp. Needs images, category and seller loaded.
--}}
@php
    $image = $listing->images->first();
    $type = $listing->type->value;
    $typeLabel = ['sale' => 'For sale', 'rent' => 'For rent', 'service' => 'Service'][$type];
    $typeClass = ['sale' => 'bg-marigold text-ink', 'rent' => 'bg-field text-white', 'service' => 'bg-cobalt text-white'][$type];
    $amount = $type === 'rent' ? $listing->daily_rate : $listing->price;
    $unit = ['sale' => null, 'rent' => '/ day', 'service' => '/ session'][$type];
    $isLarge = $size === 'large';
@endphp

<article {{ $attributes->merge(['class' => 'plate group relative flex flex-col overflow-hidden']) }}>
    <div class="ornament-band h-3 border-t-0" aria-hidden="true"></div>

    {{-- On phones a board card lies on its side (picture left, details right), one per row. --}}
    <div class="flex flex-1 {{ $isLarge ? 'flex-col' : 'max-sm:flex-row flex-col' }}">
    <div class="relative {{ $isLarge ? 'aspect-[4/3] border-b-2' : 'aspect-square sm:aspect-[4/3] max-sm:w-2/5 max-sm:shrink-0 max-sm:self-start max-sm:border-r-2 sm:border-b-2' }} overflow-hidden border-ink skeleton-tin">
        @if ($image)
            <img src="{{ $image->url() }}" alt="{{ $listing->title }}" loading="lazy" decoding="async"
                 class="size-full object-cover transition-transform duration-500 ease-[var(--ease-out-expo)] group-hover:scale-[1.03]">
        @else
            <div class="grid size-full place-items-center text-ink-soft">
                <x-icon name="box" class="size-10" />
                <span class="sr-only">No photo yet</span>
            </div>
        @endif

        <span class="absolute left-2 top-2 rounded-full border-2 border-ink px-2 py-0.5 text-[0.7rem] font-bold sm:left-3 sm:top-3 sm:px-2.5 sm:text-xs {{ $typeClass }}">{{ $typeLabel }}</span>

        @if ($listing->condition)
            <span class="absolute right-3 top-3 {{ $isLarge ? '' : 'hidden sm:inline' }} rounded-full border-2 border-ink bg-plate px-2.5 py-0.5 text-xs font-semibold">{{ $listing->condition->label() }}</span>
        @endif

        {{ $overlay ?? '' }}
    </div>

    <div class="flex min-w-0 flex-1 flex-col gap-1.5 sm:gap-2 {{ $isLarge ? 'p-5' : 'p-3 sm:p-4' }}">
        <h3 class="{{ $isLarge ? 'text-xl' : 'min-h-[2lh] text-sm sm:text-base' }} font-bold leading-snug line-clamp-2">{{ $listing->title }}</h3>

        <p class="numerals flex flex-wrap items-baseline gap-x-1.5">
            <span class="sign {{ $isLarge ? 'text-4xl' : 'text-xl sm:text-2xl' }}">Tk {{ number_format((float) $amount) }}</span>
            @if ($unit)<span class="text-xs font-semibold text-ink-soft sm:text-sm">{{ $unit }}</span>@endif
        </p>
        @if ($type === 'rent')
            <p class="numerals text-xs text-ink-soft sm:text-sm">+ Tk {{ number_format((float) $listing->deposit_amount) }} refundable deposit</p>
        @endif

        <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-1 border-t-2 border-dashed border-tin-deep pt-2 text-xs text-ink-soft sm:text-sm">
            <span class="{{ $isLarge ? '' : 'hidden sm:inline' }}">{{ $listing->category->name }}</span>
            @if ($listing->pickup_location)
                <span class="inline-flex items-center gap-1"><x-icon name="pin" class="size-4" />{{ $listing->pickup_location }}</span>
            @endif
            <span class="{{ $isLarge ? 'inline-flex' : 'hidden sm:inline-flex' }} items-center gap-1">
                <x-icon name="user" class="size-4" />{{ \Illuminate\Support\Str::of($listing->seller->name)->before(' ') }}
                @if ($listing->seller->trust_score !== null)
                    <span class="numerals inline-flex items-center gap-0.5 font-semibold text-ink"><x-icon name="star" class="size-3.5 fill-marigold" />{{ $listing->seller->trust_score }}</span>
                @endif
            </span>
        </div>

        {{ $footer ?? '' }}
    </div>
    </div>
</article>
