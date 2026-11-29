{{-- The listings board. Rendered inside the landing page, and alone for in-place filtering (X-Fragment: fresh). --}}
{{-- ============ Real listings ============ --}}
<section id="fresh" class="scroll-mt-20 py-14 md:py-20" aria-labelledby="fresh-title">
    <div class="mx-auto max-w-7xl 2xl:max-w-[90rem] px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <h2 id="fresh-title" tabindex="-1" class="outline-none sign-paint sign-scroll text-4xl md:text-5xl">
                @if ($terms)
                    Results for “{{ $terms }}”
                @elseif ($activeCategory)
                    {{ $activeCategory->name }}
                @else
                    Fresh on campus
                @endif
            </h2>
            @php
                use Illuminate\Support\Arr;

                // F2: every board link keeps the active search and filters ($query) and changes one thing; null removes a key.
                $link = fn (array $changes) => route('home', array_filter([...$query, ...$changes], fn ($value) => $value !== null)).'#fresh';
                $filtered = Arr::except($query, 'per_page') !== [];
            @endphp
            <div class="flex flex-wrap items-center gap-x-5 gap-y-3">
                <p class="numerals font-semibold text-ink-soft max-sm:mr-auto">
                    {{ $listings->total() }} {{ \Illuminate\Support\Str::plural('listing', $listings->total()) }}
                    @if ($filtered)
                        · <a href="{{ route('home', Arr::only($query, 'per_page')) }}#fresh" class="link-paint text-cobalt underline" data-fresh-link>Clear</a>
                    @endif
                </p>
                {{-- F2: your campus or every campus. Guests and admins have no campus, so only students see it. --}}
                @if ($canFilterCampus)
                    <x-slide-toggle label="Campus" class="max-sm:order-last max-sm:w-full" :options="[
                        ['label' => 'All campuses', 'href' => $link(['campus' => null]), 'current' => ($query['campus'] ?? null) !== 'mine'],
                        ['label' => 'Your campus', 'href' => $link(['campus' => 'mine']), 'current' => ($query['campus'] ?? null) === 'mine'],
                    ]" />
                @endif
                {{-- How many listings per page. --}}
                <div class="flex items-center gap-2">
                    <span class="text-sm font-semibold text-ink-soft" aria-hidden="true">Show</span>
                    <x-slide-toggle label="Listings per page" :options="collect($perPageOptions)->map(fn ($option) => [
                        'label' => $option,
                        'href' => $link(['per_page' => $option === $perPageOptions[0] ? null : $option]),
                        'current' => $perPage === $option,
                        'aria' => 'Show '.$option.' listings per page',
                    ])->all()" />
                </div>
            </div>
        </div>

        <nav class="-mx-4 mt-4 overflow-x-auto px-4 pb-4 pt-3 max-sm:[scrollbar-width:none] max-sm:[&::-webkit-scrollbar]:hidden sm:-mx-2 sm:px-2" aria-label="Categories">
            <ul class="flex gap-2">
                <li><a href="{{ $link(['category' => null]) }}" class="chip" data-fresh-link aria-current="{{ $activeCategory ? 'false' : 'true' }}">All</a></li>
                @foreach ($categories as $category)
                    <li>
                        <a href="{{ $link(['category' => $category->slug]) }}"
                           class="chip" data-fresh-link aria-current="{{ $activeCategory?->is($category) ? 'true' : 'false' }}">{{ $category->name }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        {{-- F2: price range, condition, sort and campus, styled like the hero search: tin controls on one plate.
             Condition and sort apply at once; the price applies with the arrow or Enter. --}}
        @php
            $priceBox = 'flex h-9 items-center gap-1 rounded-xl bg-tin pl-2.5 pr-1 text-sm font-medium text-ink-soft focus-within:ring-2 focus-within:ring-cobalt';
            $priceInput = 'h-full w-16 border-0 bg-transparent p-0 text-sm font-semibold text-ink [font-variant-numeric:lining-nums_proportional-nums] placeholder:text-ink-soft focus:outline-none focus:ring-0';
        @endphp
        @php
            // How many filters are on (price counts once), shown on the phone's Filters button.
            $activeFilters = (int) (isset($query['min_price']) || isset($query['max_price'])) + (int) isset($query['condition']) + (int) isset($query['sort']);
        @endphp
        {{-- Phones: the bar folds behind this button so the listings start higher. Larger screens always show it. --}}
        <button type="button" x-data @if ($errors->hasAny(['min_price', 'max_price', 'condition', 'sort'])) x-init="$store.boardFilters.open = true" @endif @click="$store.boardFilters.open = ! $store.boardFilters.open" :aria-expanded="$store.boardFilters.open.toString()" aria-controls="board-filters"
                class="step-btn relative mb-2 inline-flex h-8 items-center gap-1.5 rounded-full border-2 border-ink bg-plate px-3 text-[0.8125rem] font-bold sm:hidden">
            <x-icon name="sliders" class="size-4" />
            Filters
            @if ($activeFilters)
                <span class="numerals grid min-w-5 place-items-center rounded-full bg-ink px-1.5 text-xs text-marigold">{{ $activeFilters }}<span class="sr-only"> on</span></span>
            @endif
            <svg class="size-4 transition-transform duration-300 ease-[var(--ease-out-expo)]" :class="$store.boardFilters.open && 'rotate-180'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
        </button>
        {{-- Phones: the bar unrolls from the top (its row grows from 0fr to 1fr). It clips only while moving, so the
             dropdowns can open past it, and it doesn't animate when the board reloads. Larger screens: always open. --}}
        <div x-data="{ settled: false, ready: false }"
             x-init="settled = $store.boardFilters.open; $watch('$store.boardFilters.open', open => { if (! open) settled = false }); requestAnimationFrame(() => ready = true)"
             @transitionend.self="settled = $store.boardFilters.open"
             :class="{ 'grid-rows-[1fr]': $store.boardFilters.open, 'grid-rows-[0fr]': ! $store.boardFilters.open, 'transition-[grid-template-rows] duration-300 ease-[var(--ease-out-expo)] motion-reduce:transition-none': ready }"
             class="grid grid-rows-[0fr] sm:!grid-rows-[1fr]">
        <div class="min-h-0 overflow-hidden sm:!overflow-visible" :class="{ 'overflow-hidden': ! settled }">
        <form id="board-filters" method="GET" action="{{ route('home') }}#fresh" data-fresh-form aria-label="Filter and sort"
              class="plate flex flex-wrap items-center gap-x-4 gap-y-2 !rounded-[1.25rem] p-1.5 text-sm">
            @foreach (Arr::only($query, ['q', 'category', 'campus', 'per_page']) as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach

            <div x-data="priceRange({{ $priceCeiling }}, @js($query['min_price'] ?? old('min_price')), @js($query['max_price'] ?? old('max_price')))"
                 role="group" aria-labelledby="price-label" class="flex w-full flex-wrap items-center gap-x-3 gap-y-2 sm:w-auto">
                <span id="price-label" class="pl-1 font-semibold">Price</span>
                {{-- Two thumbs on one track; they only move the numbers, the arrow applies them. --}}
                <div class="price-range relative h-9 min-w-40 flex-1 sm:w-44 sm:flex-none 2xl:w-72" :style="`--lo: ${loVal / ceiling}; --hi: ${hiVal / ceiling}`" style="--lo: 0; --hi: 1">
                    <input type="range" min="0" max="{{ $priceCeiling }}" step="50" :value="loVal" @input="slideMin($event)" aria-label="Lowest price" :class="loVal > ceiling / 2 && 'z-[2]'">
                    <input type="range" min="0" max="{{ $priceCeiling }}" step="50" :value="hiVal" @input="slideMax($event)" aria-label="Highest price">
                </div>
                <div class="flex items-center gap-1.5">
                    <label class="{{ $priceBox }} {{ $errors->has('min_price') ? 'ring-2 ring-danger' : '' }}">Tk
                        <input id="min_price" name="min_price" inputmode="numeric" placeholder="0" x-model="min" aria-label="Lowest price in Taka"
                               aria-invalid="{{ $errors->has('min_price') ? 'true' : 'false' }}" class="{{ $priceInput }}">
                    </label>
                    <span class="font-bold text-ink-soft" aria-hidden="true">–</span>
                    <label class="{{ $priceBox }} {{ $errors->has('max_price') ? 'ring-2 ring-danger' : '' }}">Tk
                        <input id="max_price" name="max_price" inputmode="numeric" placeholder="{{ number_format($priceCeiling) }}" x-model="max" aria-label="Highest price in Taka"
                               aria-invalid="{{ $errors->has('max_price') ? 'true' : 'false' }}" class="{{ $priceInput }}">
                    </label>
                    <button type="submit" title="Apply price" class="relative isolate grid size-9 shrink-0 place-items-center overflow-hidden rounded-xl bg-ink text-white [transition:color_200ms,background-color_0s] hover:bg-marigold hover:[transition:color_200ms,background-color_0s_140ms] focus-visible:bg-marigold focus-visible:[transition:color_200ms,background-color_0s_140ms] before:absolute before:inset-0 before:-z-10 before:scale-0 before:rounded-[inherit] before:bg-marigold before:transition-transform before:duration-[350ms] before:ease-[var(--ease-out-expo)] hover:text-ink hover:before:scale-[1.15] focus-visible:text-ink focus-visible:before:scale-[1.15] motion-reduce:before:transition-none">
                        <span class="sr-only">Apply price</span>
                        <x-icon name="arrow-right" stroke-width="2.75" class="size-5" />
                    </button>
                </div>
            </div>

            <x-paint-select name="condition" id="condition" label="Condition" prefix="Condition" compact :value="$query['condition'] ?? ''" class="w-full sm:w-44"
                            :options="collect(['' => 'Any'] + $conditions)->map(fn ($label, $value) => ['value' => (string) $value, 'label' => $label])->values()->all()" />

            <x-paint-select name="sort" id="sort" label="Sort" prefix="Sort" compact :value="$query['sort'] ?? array_key_first($sorts)" class="w-full sm:ml-auto sm:w-56"
                            :options="collect($sorts)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values()->all()" />

        </form>
        </div>
        </div>
        <x-input-error :messages="collect(['min_price', 'max_price', 'condition', 'sort', 'campus'])->flatMap(fn ($field) => $errors->get($field))->unique()->all()" />

        @if ($listings->isEmpty())
            <div class="plate mt-8 flex flex-col items-center gap-4 px-6 py-14 text-center">
                <x-icon name="search" class="size-10 text-ink-soft" />
                @if ($filtered)
                    <p class="text-xl font-bold">Nothing matches that yet.</p>
                    <p class="max-w-md text-ink-soft">Try a shorter word or another category. New listings show up here as soon as students post them.</p>
                    <a href="{{ route('home') }}#fresh" class="btn-paint btn-plate" data-fresh-link>Show everything</a>
                @else
                    <p class="text-xl font-bold">No listings yet.</p>
                    <p class="max-w-md text-ink-soft">Be the first to post a book, a gadget or a skill.</p>
                    <a href="{{ route('register') }}" class="btn-paint btn-rani">Join and post something</a>
                @endif
            </div>
        @else
            <ul class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 sm:gap-5 lg:grid-cols-4 lg:gap-6" data-reveal-list>
                @foreach ($listings as $listing)
                    <li class="flex" style="--i: {{ $loop->index }}">
                        <x-listing-plate :listing="$listing" class="w-full">
                            <x-slot:footer>
                                <x-add-to-cart :listing="$listing" :in-cart="in_array($listing->id, $cartListingIds, true)" class="pt-2" />
                            </x-slot:footer>
                        </x-listing-plate>
                    </li>
                @endforeach
            </ul>

            @if ($listings->hasPages())
                <nav class="mt-10 flex items-center justify-between gap-4" aria-label="Pages">
                    @if ($listings->onFirstPage())
                        <span class="btn-paint btn-plate" aria-disabled="true">Newer</span>
                    @else
                        <a href="{{ $listings->previousPageUrl() }}" class="btn-paint btn-plate" rel="prev" data-fresh-link>Newer</a>
                    @endif
                    <span class="numerals font-semibold text-ink-soft">Page {{ $listings->currentPage() }} of {{ $listings->lastPage() }}</span>
                    @if ($listings->hasMorePages())
                        <a href="{{ $listings->nextPageUrl() }}" class="btn-paint btn-plate" rel="next" data-fresh-link>Older</a>
                    @else
                        <span class="btn-paint btn-plate" aria-disabled="true">Older</span>
                    @endif
                </nav>
            @endif
        @endif
    </div>
</section>

