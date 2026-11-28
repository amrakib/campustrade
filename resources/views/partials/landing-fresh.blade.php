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
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <p class="numerals font-semibold text-ink-soft">
                    {{ $listings->total() }} {{ \Illuminate\Support\Str::plural('listing', $listings->total()) }}
                    @if ($filtered)
                        · <a href="{{ route('home', Arr::only($query, 'per_page')) }}#fresh" class="link-paint text-cobalt underline" data-fresh-link>Clear</a>
                    @endif
                </p>
                {{-- How many listings per page (painted segmented control). --}}
                <div class="flex items-center gap-2" role="group" aria-label="Listings per page">
                    <span class="text-sm font-semibold text-ink-soft">Show</span>
                    <div class="flex rounded-full border-2 border-ink bg-plate p-0.5">
                        @foreach ($perPageOptions as $option)
                            <a href="{{ $link(['per_page' => $option === $perPageOptions[0] ? null : $option]) }}"
                               data-fresh-link aria-current="{{ $perPage === $option ? 'true' : 'false' }}"
                               aria-label="Show {{ $option }} listings per page"
                               class="step-btn {{ $perPage === $option ? 'is-current bg-ink text-marigold' : 'text-ink' }} numerals relative min-w-10 rounded-full px-3 py-1 text-center text-sm font-bold">{{ $option }}</a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <nav class="-mx-4 mt-4 overflow-x-auto px-4 pb-4 pt-3 sm:-mx-2 sm:px-2" aria-label="Categories">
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

        {{-- F2: price range, condition, sort and campus. Selects apply at once; prices apply with the button or Enter. --}}
        @php $select = 'h-10 rounded-[var(--radius-control)] border-2 border-ink bg-white pl-3 pr-9 text-sm font-semibold focus:border-ink focus:shadow-[0_0_0_3px_var(--color-cobalt)] focus:outline-none focus:ring-0'; @endphp
        <form method="GET" action="{{ route('home') }}#fresh" data-fresh-form x-data aria-label="Filter and sort"
              class="plate flex flex-wrap items-end gap-x-5 gap-y-3 px-4 py-3">
            @foreach (Arr::only($query, ['q', 'category', 'campus', 'per_page']) as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach

            <fieldset class="flex items-end gap-2">
                <legend class="mb-1 text-xs font-bold text-ink-soft">Price (Tk)</legend>
                <label class="sr-only" for="min_price">Lowest price</label>
                <input id="min_price" name="min_price" inputmode="numeric" placeholder="Min" value="{{ old('min_price', $query['min_price'] ?? '') }}"
                       aria-invalid="{{ $errors->has('min_price') ? 'true' : 'false' }}"
                       class="{{ $select }} numerals w-24 pr-3 aria-[invalid=true]:border-danger">
                <span class="pb-2 font-bold text-ink-soft" aria-hidden="true">–</span>
                <label class="sr-only" for="max_price">Highest price</label>
                <input id="max_price" name="max_price" inputmode="numeric" placeholder="Max" value="{{ old('max_price', $query['max_price'] ?? '') }}"
                       aria-invalid="{{ $errors->has('max_price') ? 'true' : 'false' }}"
                       class="{{ $select }} numerals w-24 pr-3 aria-[invalid=true]:border-danger">
            </fieldset>

            <label class="flex flex-col gap-1 text-xs font-bold text-ink-soft">
                Condition
                <select name="condition" @change="$el.form.requestSubmit()" class="{{ $select }} text-ink">
                    <option value="">Any</option>
                    @foreach ($conditions as $value => $label)
                        <option value="{{ $value }}" @selected(($query['condition'] ?? null) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <label class="flex flex-col gap-1 text-xs font-bold text-ink-soft">
                Sort
                <select name="sort" @change="$el.form.requestSubmit()" class="{{ $select }} text-ink">
                    @foreach ($sorts as $value => $label)
                        <option value="{{ $value }}" @selected(($query['sort'] ?? array_key_first($sorts)) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <button type="submit" class="btn-paint btn-plate !min-h-10 text-sm">Apply</button>

            {{-- Guests and admins have no campus, so this only shows for students. --}}
            @if ($canFilterCampus)
                <div class="flex rounded-full border-2 border-ink bg-plate p-0.5 sm:ml-auto" role="group" aria-label="Campus">
                    @foreach ([null => 'All campuses', 'mine' => 'Your campus'] as $value => $label)
                        @php $current = ($query['campus'] ?? null) === ($value ?: null); @endphp
                        <a href="{{ $link(['campus' => $value ?: null]) }}" data-fresh-link aria-current="{{ $current ? 'true' : 'false' }}"
                           class="step-btn {{ $current ? 'is-current bg-ink text-marigold' : 'text-ink' }} relative rounded-full px-3.5 py-1.5 text-sm font-bold">{{ $label }}</a>
                    @endforeach
                </div>
            @endif
        </form>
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
            <ul class="mt-8 grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-5 lg:grid-cols-4 lg:gap-6" data-reveal-list>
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

