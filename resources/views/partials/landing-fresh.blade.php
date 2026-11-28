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
                // Query values to keep on every board link; the default page size stays out of the URL.
                $keepPerPage = $perPage !== $perPageOptions[0] ? $perPage : null;
            @endphp
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <p class="numerals font-semibold text-ink-soft">
                    {{ $listings->total() }} {{ \Illuminate\Support\Str::plural('listing', $listings->total()) }}
                    @if ($terms || $activeCategory)
                        · <a href="{{ route('home', array_filter(['per_page' => $keepPerPage])) }}#fresh" class="link-paint text-cobalt underline" data-fresh-link>Clear</a>
                    @endif
                </p>
                {{-- How many listings per page (painted segmented control). --}}
                <div class="flex items-center gap-2" role="group" aria-label="Listings per page">
                    <span class="text-sm font-semibold text-ink-soft">Show</span>
                    <div class="flex rounded-full border-2 border-ink bg-plate p-0.5">
                        @foreach ($perPageOptions as $option)
                            <a href="{{ route('home', array_filter(['q' => $terms, 'category' => $activeCategory?->slug, 'per_page' => $option === $perPageOptions[0] ? null : $option])) }}#fresh"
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
                <li><a href="{{ route('home', array_filter(['q' => $terms, 'per_page' => $keepPerPage])) }}#fresh" class="chip" data-fresh-link aria-current="{{ $activeCategory ? 'false' : 'true' }}">All</a></li>
                @foreach ($categories as $category)
                    <li>
                        <a href="{{ route('home', array_filter(['q' => $terms, 'category' => $category->slug, 'per_page' => $keepPerPage])) }}#fresh"
                           class="chip" data-fresh-link aria-current="{{ $activeCategory?->is($category) ? 'true' : 'false' }}">{{ $category->name }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        @if ($listings->isEmpty())
            <div class="plate mt-8 flex flex-col items-center gap-4 px-6 py-14 text-center">
                <x-icon name="search" class="size-10 text-ink-soft" />
                @if ($terms || $activeCategory)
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

