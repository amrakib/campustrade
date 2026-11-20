<x-site-layout description="Buy, sell, rent and book services from students on your campus. Real listings, campus pickup, and every sale protected until the handover.">

    {{-- ============ First viewport: the green enamel field ============ --}}
    <section class="on-field relative overflow-hidden bg-field text-field-ink" aria-labelledby="hero-title">
        <div class="ornament-band roll h-8 border-t-0 lg:hidden" aria-hidden="true"></div>

        <div class="lg:px-8 lg:py-8">
        <div class="painted-frame-lg hero-recede mx-auto grid max-w-7xl gap-10 px-4 py-10 sm:px-6 md:py-14 lg:grid-cols-[1.1fr_0.9fr] lg:items-center lg:gap-14 lg:px-10 lg:py-12">
            <div class="flex flex-col gap-6">
                <h1 id="hero-title" class="sign-paint m-paint text-[2.6rem] sm:text-6xl lg:text-7xl">
                    Buy, sell, rent and book <span class="accent">on campus.</span>
                </h1>
                <p class="m-rise max-w-xl text-lg leading-relaxed sm:text-xl" style="--d: 260ms">
                    Textbooks, calculators, cameras and tutors from students near you. Pick up between classes, with every sale held for you until the handover.
                </p>

                {{-- Primary action: a working search over real listings --}}
                <form method="GET" action="{{ route('home') }}#fresh" role="search"
                      x-data="{ busy: false }" @submit="busy = true"
                      class="plate m-rise flex flex-col gap-2 p-2 text-ink sm:flex-row sm:items-stretch" style="--d: 380ms">
                    <label for="q" class="sr-only">What do you need?</label>
                    <div class="relative flex-1">
                        <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-5 -translate-y-1/2 text-ink-soft" />
                        <input id="q" name="q" type="search" value="{{ $terms }}" maxlength="100" autocomplete="off"
                               placeholder="What do you need?"
                               class="h-12 w-full rounded-[var(--radius-control)] border-0 bg-tin pl-10 pr-3 text-base font-medium placeholder:text-ink-soft focus:ring-2 focus:ring-cobalt">
                    </div>
                    <label for="category" class="sr-only">Category</label>
                    <select id="category" name="category"
                            class="h-12 rounded-[var(--radius-control)] border-0 bg-tin pl-3 pr-9 font-medium focus:ring-2 focus:ring-cobalt sm:w-48">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->slug }}" @selected($activeCategory?->is($category))>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn-paint btn-marigold h-12 sm:px-6" :aria-busy="busy.toString()">
                        <svg x-show="busy" x-cloak class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" stroke-dasharray="40 20" /></svg>
                        <span>Search</span>
                    </button>
                </form>
                @if ($errors->any())
                    <p class="rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 py-2 text-sm font-semibold text-danger" role="alert">{{ $errors->first() }}</p>
                @endif

                <p class="m-rise text-base" style="--d: 480ms">
                    @guest
                        Have something to sell?
                        <a href="{{ route('register') }}" class="link-paint font-bold text-marigold underline">Join with your university email</a>
                        and list it in a minute.
                    @else
                        Welcome back, {{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }}.
                        <a href="{{ route('dashboard') }}" class="font-bold text-marigold underline">Go to your dashboard</a>.
                    @endguest
                </p>
            </div>

            {{-- The mechanism, demonstrated on a real listing --}}
            @if ($showcase)
                <div x-data="handoverDemo" class="m-hang mx-auto flex w-full max-w-md flex-col gap-4">
                    <x-listing-plate :listing="$showcase" size="large" class="text-ink">
                        <x-slot:overlay>
                            {{-- Reserved: hazard tape with the hold counter --}}
                            <div x-show="step === 1" x-cloak
                                 class="absolute inset-x-0 top-1/2 -translate-y-1/2 -rotate-3 scale-110">
                                <div class="tape anim-tape flex justify-center py-2">
                                    <span class="numerals rounded-md border-2 border-ink bg-white px-3 py-1 text-lg font-extrabold">
                                        Reserved <span x-text="clock">15:00</span>
                                    </span>
                                </div>
                            </div>
                            {{-- Handover code panel --}}
                            <div x-show="step === 2" x-cloak
                                 class="hatch-ink anim-fade absolute inset-0 grid place-items-center p-4">
                                <div class="plate anim-lift -rotate-2 px-5 py-4 text-center">
                                    <p class="text-sm font-semibold text-ink-soft">Your one-time handover code</p>
                                    <p class="numerals sign mt-1 text-4xl tracking-[0.12em]">482 913</p>
                                </div>
                            </div>
                            {{-- Handed over: the stamp lands once --}}
                            <template x-if="step === 3">
                                <div class="absolute inset-0 grid place-items-center">
                                    <span class="stamp stamp-land px-6 py-2.5 text-3xl">Handed over</span>
                                </div>
                            </template>
                        </x-slot:overlay>
                    </x-listing-plate>

                    <div class="plate relative grid grid-cols-4 p-1 text-ink" role="group" aria-label="How a sale stays safe">
                        {{-- Sliding ink marker: shows which step is on screen. --}}
                        <span aria-hidden="true" class="absolute inset-y-1 left-1 w-[calc((100%-0.5rem)/4)] rounded-[calc(var(--radius-plate)-6px)] bg-ink transition-transform duration-300 ease-[var(--ease-out-expo)] motion-reduce:transition-none"
                              :style="{ transform: 'translateX(' + (step * 100) + '%)' }"></span>
                        @foreach (['Available', 'Reserved', 'Code', 'Done'] as $i => $label)
                            <button type="button" @click="show({{ $i }})" :aria-pressed="(step === {{ $i }}).toString()"
                                    class="relative z-10 rounded-[calc(var(--radius-plate)-6px)] px-1 py-2 text-sm font-bold transition-colors duration-200"
                                    :class="step === {{ $i }} ? 'text-marigold' : 'hover:bg-tin'">{{ $label }}</button>
                        @endforeach
                    </div>

                    <p class="min-h-[4.5rem] text-base leading-relaxed" aria-live="polite">
                        <span x-show="step === 0" class="anim-fade">Add it to your cart. Checking out reserves it for you.</span>
                        <span x-show="step === 1" x-cloak class="anim-fade">Held for you for 15 minutes while you pay. Nobody else can pay for it.</span>
                        <span x-show="step === 2" x-cloak class="anim-fade">Paid. At the meetup you give the seller your one-time code.</span>
                        <span x-show="step === 3" x-cloak class="anim-fade">The code matches, so the sale completes. Five wrong tries lock it.</span>
                    </p>
                    <p class="-mt-2 text-sm text-field-ink/80">The newest listing on the board. The timer and code are a demonstration.</p>
                </div>
            @else
                <div class="plate mx-auto grid aspect-[4/5] w-full max-w-md place-items-center p-8 text-center text-ink">
                    <div class="flex flex-col items-center gap-3">
                        <x-icon name="box" class="size-10 text-ink-soft" />
                        <p class="text-lg font-bold">The first listing will appear here.</p>
                        <p class="text-ink-soft">Post something and it’s on the board for everyone on campus.</p>
                    </div>
                </div>
            @endif
        </div>
        </div>

        <div class="ornament-band roll h-8 border-b-0 lg:hidden" aria-hidden="true"></div>
    </section>

    {{-- ============ Real listings ============ --}}
    <section id="fresh" class="scroll-mt-20 py-14 md:py-20" aria-labelledby="fresh-title">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <h2 id="fresh-title" class="sign-paint sign-scroll text-4xl md:text-5xl">
                    @if ($terms)
                        Results for “{{ $terms }}”
                    @elseif ($activeCategory)
                        {{ $activeCategory->name }}
                    @else
                        Fresh on campus
                    @endif
                </h2>
                <p class="numerals font-semibold text-ink-soft">
                    {{ $listings->total() }} {{ \Illuminate\Support\Str::plural('listing', $listings->total()) }}
                    @if ($terms || $activeCategory)
                        · <a href="{{ route('home') }}#fresh" class="text-cobalt underline">Clear</a>
                    @endif
                </p>
            </div>

            <nav class="-mx-4 mt-6 overflow-x-auto px-4 pb-2 sm:mx-0 sm:px-0" aria-label="Categories">
                <ul class="flex gap-2">
                    <li><a href="{{ route('home', array_filter(['q' => $terms])) }}#fresh" class="chip" aria-current="{{ $activeCategory ? 'false' : 'true' }}">All</a></li>
                    @foreach ($categories as $category)
                        <li>
                            <a href="{{ route('home', array_filter(['q' => $terms, 'category' => $category->slug])) }}#fresh"
                               class="chip" aria-current="{{ $activeCategory?->is($category) ? 'true' : 'false' }}">{{ $category->name }}</a>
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
                        <a href="{{ route('home') }}#fresh" class="btn-paint btn-plate">Show everything</a>
                    @else
                        <p class="text-xl font-bold">No listings yet.</p>
                        <p class="max-w-md text-ink-soft">Be the first to post a book, a gadget or a skill.</p>
                        <a href="{{ route('register') }}" class="btn-paint btn-rani">Join and post something</a>
                    @endif
                </div>
            @else
                <ul class="mt-8 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4" data-reveal-list>
                    @foreach ($listings as $listing)
                        <li class="flex" style="--i: {{ $loop->index }}"><x-listing-plate :listing="$listing" class="w-full" /></li>
                    @endforeach
                </ul>

                @if ($listings->hasPages())
                    <nav class="mt-10 flex items-center justify-between gap-4" aria-label="Pages">
                        @if ($listings->onFirstPage())
                            <span class="btn-paint btn-plate" aria-disabled="true">Newer</span>
                        @else
                            <a href="{{ $listings->previousPageUrl() }}" class="btn-paint btn-plate" rel="prev">Newer</a>
                        @endif
                        <span class="numerals font-semibold text-ink-soft">Page {{ $listings->currentPage() }} of {{ $listings->lastPage() }}</span>
                        @if ($listings->hasMorePages())
                            <a href="{{ $listings->nextPageUrl() }}" class="btn-paint btn-plate" rel="next">Older</a>
                        @else
                            <span class="btn-paint btn-plate" aria-disabled="true">Older</span>
                        @endif
                    </nav>
                @endif
            @endif
        </div>
    </section>

    {{-- ============ How it works: three ways to trade, each shown working ============ --}}
    <section id="how" class="scroll-mt-20 bg-tin pb-14 md:pb-20" aria-labelledby="how-title">
        <div class="ornament-band mb-14 h-8 md:mb-20" aria-hidden="true"></div>
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2 id="how-title" class="sign-paint sign-scroll max-w-3xl text-4xl md:text-5xl">One account. Three ways to trade.</h2>
            <p class="mt-4 max-w-2xl text-lg text-ink-soft">The same student buys a book on Monday, rents out a camera on Wednesday and tutors on Friday.</p>

            <div class="mt-12 grid gap-10 lg:grid-cols-3 lg:gap-8" data-reveal-list>
                {{-- Buy --}}
                <div class="flex flex-col gap-4" style="--i: 0">
                    <h3 class="sign-paint text-3xl">Buy</h3>
                    <p class="text-ink-soft">Put items from different sellers in one cart. Checkout reserves them and splits the order by seller, so each handover is its own.</p>
                    @if ($showcase)
                        <div class="plate mt-auto p-4">
                            <p class="text-sm font-semibold text-ink-soft">Your cart</p>
                            <div class="mt-3 flex items-start justify-between gap-4 border-b-2 border-dashed border-tin-deep pb-3">
                                <div>
                                    <p class="font-bold leading-snug">{{ $showcase->title }}</p>
                                    <p class="text-sm text-ink-soft">from {{ \Illuminate\Support\Str::of($showcase->seller->name)->before(' ') }} · {{ $showcase->pickup_location }}</p>
                                </div>
                                <p class="numerals font-bold">Tk {{ number_format((float) $showcase->price) }}</p>
                            </div>
                            <div class="mt-3 flex items-baseline justify-between">
                                <p class="font-semibold">Total</p>
                                <p class="numerals sign text-2xl">Tk {{ number_format((float) $showcase->price) }}</p>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Rent --}}
                <div class="flex flex-col gap-4" style="--i: 1">
                    <h3 class="sign-paint text-3xl">Rent</h3>
                    <p class="text-ink-soft">Borrow a camera or a tent by the day. You pay the daily rate for the days you pick plus a deposit you get back, and taken dates can never be double-booked.</p>
                    @if ($rentExample)
                        @php
                            $days = 3;
                            $booked = collect(range(0, 13))->mapWithKeys(fn ($d) => [$d => $rentExample->rentals->contains(
                                fn ($r) => today()->addDays($d)->betweenIncluded($r->start_date, $r->end_date)
                            )]);
                        @endphp
                        <div class="plate mt-auto p-4">
                            <p class="font-bold leading-snug">{{ $rentExample->title }}</p>
                            <ul class="mt-3 grid grid-cols-7 gap-1" aria-label="Next two weeks">
                                @foreach ($booked as $offset => $isBooked)
                                    @php $day = today()->addDays($offset); @endphp
                                    <li class="numerals flex flex-col items-center rounded-md border-2 py-1 text-xs {{ $isBooked ? 'skeleton-tin border-ink-soft text-ink-soft' : 'border-tin-deep' }}"
                                        @if ($isBooked) aria-label="{{ $day->format('D j M') }}, booked" @endif>
                                        <span class="font-semibold">{{ $day->format('D') }}</span>
                                        <span class="{{ $isBooked ? 'line-through' : 'font-bold' }}">{{ $day->format('j') }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            <p class="mt-1 text-xs text-ink-soft">Striped days are already booked.</p>
                            <p class="numerals mt-3 border-t-2 border-dashed border-tin-deep pt-3 text-sm">
                                {{ $days }} days × Tk {{ number_format((float) $rentExample->daily_rate) }}
                                + Tk {{ number_format((float) $rentExample->deposit_amount) }} deposit
                                = <span class="sign text-xl">Tk {{ number_format($days * (float) $rentExample->daily_rate + (float) $rentExample->deposit_amount) }}</span>
                            </p>
                        </div>
                    @endif
                </div>

                {{-- Book --}}
                <div class="flex flex-col gap-4" style="--i: 2">
                    <h3 class="sign-paint text-3xl">Book</h3>
                    <p class="text-ink-soft">Tutors and repairers publish weekly time slots. Each slot takes exactly one student, and nobody can cancel in the last two hours.</p>
                    @if ($serviceExample)
                        @php $dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']; @endphp
                        <div class="plate mt-auto p-4">
                            <div class="flex items-start justify-between gap-4">
                                <p class="font-bold leading-snug">{{ $serviceExample->title }}</p>
                                <p class="numerals shrink-0 font-bold">Tk {{ number_format((float) $serviceExample->price) }}</p>
                            </div>
                            <ul class="mt-3 flex flex-wrap gap-2" aria-label="This week’s slots">
                                @foreach ($serviceExample->serviceSlots as $slot)
                                    @php $taken = $slot->bookings->isNotEmpty(); @endphp
                                    <li class="numerals rounded-full border-2 px-3 py-1 text-sm font-semibold {{ $taken ? 'skeleton-tin border-ink-soft text-ink-soft line-through' : 'border-ink' }}">
                                        {{ $dayNames[$slot->day_of_week] }} {{ \Illuminate\Support\Str::substr($slot->start_time, 0, 5) }}
                                        @if ($taken)<span class="sr-only">, taken</span>@endif
                                    </li>
                                @endforeach
                            </ul>
                            <p class="mt-2 text-xs text-ink-soft">Struck-through slots are taken this week.</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Safety, stated as mechanisms --}}
            {{-- Each safeguard is shown as the painted object the product actually uses. --}}
            <div class="mt-16 border-t-2 border-ink pt-10">
                <h3 class="sign-paint sign-scroll text-3xl">Safer than a group chat</h3>
                <ul class="mt-8 grid gap-x-12 gap-y-10 md:grid-cols-2" data-reveal>
                    <li class="flex flex-col gap-4 sm:flex-row sm:items-center">
                        <div class="relative grid h-24 w-full shrink-0 place-items-center overflow-hidden sm:w-44" aria-hidden="true">
                            <div class="tape r-tape absolute inset-x-0 top-1/2 h-10 -translate-y-1/2 -rotate-6"></div>
                            <span class="numerals r-lift relative -rotate-6 rounded-md border-2 border-ink bg-white px-3 py-1 font-extrabold">Reserved 15:00</span>
                        </div>
                        <div>
                            <p class="text-lg font-bold">Reserved while you pay</p>
                            <p class="mt-1 max-w-prose text-ink-soft">Checkout holds the item for 15 minutes. Two buyers can never pay for the same thing, and a failed payment frees it again.</p>
                        </div>
                    </li>
                    <li class="flex flex-col gap-4 sm:flex-row sm:items-center">
                        <div class="grid h-24 w-full shrink-0 place-items-center sm:w-44" aria-hidden="true">
                            <div class="plate r-lift rotate-2 px-4 py-2 text-center">
                                <p class="text-xs font-semibold text-ink-soft">Handover code</p>
                                <p class="numerals text-2xl font-extrabold tracking-[0.12em]">482 913</p>
                            </div>
                        </div>
                        <div>
                            <p class="text-lg font-bold">A code at the handover</p>
                            <p class="mt-1 max-w-prose text-ink-soft">The sale completes only when the seller enters your one-time code at the meetup. Five wrong tries lock it.</p>
                        </div>
                    </li>
                    <li class="flex flex-col gap-4 sm:flex-row sm:items-center">
                        <div class="grid h-24 w-full shrink-0 place-items-center sm:w-44" aria-hidden="true">
                            <div class="r-lift -rotate-2 overflow-hidden rounded-[var(--radius-control)] border-2 border-ink">
                                <div class="ornament-band h-3 border-y-0"></div>
                                <p class="inline-flex items-center gap-1.5 bg-marigold px-4 py-2 font-extrabold">
                                    <x-icon name="star" class="size-5 fill-white" /> Completed trades only
                                </p>
                            </div>
                        </div>
                        <div>
                            <p class="text-lg font-bold">Trust from real trades</p>
                            <p class="mt-1 max-w-prose text-ink-soft">Seller scores come only from reviews of completed trades, one review per trade.</p>
                        </div>
                    </li>
                    <li class="flex flex-col gap-4 sm:flex-row sm:items-center">
                        <div class="grid h-24 w-full shrink-0 place-items-center sm:w-44" aria-hidden="true">
                            <span class="stamp r-stamp px-4 py-1.5 text-xl">Removed</span>
                        </div>
                        <div>
                            <p class="text-lg font-bold">Reports that get acted on</p>
                            <p class="mt-1 max-w-prose text-ink-soft">Report a listing or a user. Admins can warn, remove or suspend, and every action is logged.</p>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </section>

    {{-- ============ Close ============ --}}
    <section class="on-field bg-field text-field-ink" aria-labelledby="close-title">
        <div class="ornament-band roll h-8 border-t-0" aria-hidden="true"></div>
        <div class="mx-auto flex max-w-7xl flex-col items-start gap-6 px-4 py-14 sm:px-6 md:flex-row md:items-center md:justify-between md:py-16 lg:px-8">
            <div>
                <h2 id="close-title" class="sign-paint sign-scroll text-4xl md:text-5xl">Got something sitting in your room?</h2>
                <p class="mt-3 max-w-xl text-lg">Someone a few buildings away needs it. Listing takes a minute.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                @guest
                    <a href="{{ route('register') }}" class="btn-paint btn-marigold text-lg">Join free <x-icon name="arrow-right" /></a>
                    <a href="{{ route('login') }}" class="btn-paint btn-ghost-field text-lg">Log in</a>
                @else
                    <a href="{{ route('dashboard') }}" class="btn-paint btn-marigold text-lg">Go to your dashboard <x-icon name="arrow-right" /></a>
                @endguest
            </div>
        </div>
    </section>
</x-site-layout>
