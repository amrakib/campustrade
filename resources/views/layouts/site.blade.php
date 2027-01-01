<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="campustrade">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#16120f">
    @auth <meta name="user-id" content="{{ auth()->id() }}"> @endauth {{-- live updates listen on this student's private channel --}}
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name', 'CampusTrade') }}</title>
    <meta name="description" content="{{ $description ?? 'Buy, sell, rent and book services from students on your campus.' }}">
    @include('partials.motion-ready')
    <link rel="preload" href="{{ Vite::asset('resources/fonts/bricolage-grotesque-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-dvh flex-col bg-tin font-sans text-ink antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 btn-paint btn-marigold">Skip to content</a>

    <header class="hood sticky top-0 z-40" x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false">
        <nav class="mx-auto flex h-14 sm:h-16 max-w-7xl 2xl:max-w-[90rem] items-center gap-6 pl-12 pr-4 sm:px-14 lg:pl-14 lg:px-8" aria-label="Main">
            <a href="{{ route('home') }}" class="hood-tab shrink-0" aria-label="CampusTrade home"><x-wordmark class="vt-wordmark" /><svg class="hood-shoulder is-left" viewBox="0 0 36.5 30" aria-hidden="true" focusable="false"><path fill="#16120f" d="M0 0H36.5V22H36A17.18 17.18 0 0 1 21.05 13.28A24.18 24.18 0 0 0 0 1Z"/><path d="M0 6A19.18 19.18 0 0 1 16.69 15.74A22.18 22.18 0 0 0 36 27H36.5" fill="none" stroke="#bb3f5a" stroke-width="4"/><path d="M0 2.5A22.68 22.68 0 0 1 19.74 14.01A18.68 18.68 0 0 0 36 23.5H36.5" fill="none" stroke="#f7c531" stroke-width="3"/></svg><svg class="hood-shoulder is-right" viewBox="0 0 36.5 30" aria-hidden="true" focusable="false"><path fill="#16120f" d="M0 0H36.5V22H36A17.18 17.18 0 0 1 21.05 13.28A24.18 24.18 0 0 0 0 1Z"/><path d="M0 6A19.18 19.18 0 0 1 16.69 15.74A22.18 22.18 0 0 0 36 27H36.5" fill="none" stroke="#bb3f5a" stroke-width="4"/><path d="M0 2.5A22.68 22.68 0 0 1 19.74 14.01A18.68 18.68 0 0 0 36 23.5H36.5" fill="none" stroke="#f7c531" stroke-width="3"/></svg></a>

            <ul class="mb-[7px] hidden items-center gap-1 xl:flex">
                <li><a href="{{ route('home') }}#fresh" class="nav-link rounded-[var(--radius-control)] px-3 py-2 font-semibold relative">Browse</a></li>
                {{-- F5: signed-in students get For you here; How it works stays in the footer. --}}
                @auth
                    <li><a href="{{ route('recommendations') }}" @if (request()->routeIs('recommendations')) aria-current="page" @endif class="nav-link rounded-[var(--radius-control)] px-3 py-2 font-semibold relative">For you</a></li>
                @else
                    <li><a href="{{ route('home') }}#how" class="nav-link rounded-[var(--radius-control)] px-3 py-2 font-semibold relative">How it works</a></li>
                @endauth
                @auth
                    <li><a href="{{ route('orders.index') }}" @if (request()->routeIs('orders.*')) aria-current="page" @endif class="nav-link inline-flex items-center gap-1.5 rounded-[var(--radius-control)] px-3 py-2 font-semibold relative">Orders @include('partials.nav-badge', ['key' => 'orders', 'count' => $nav['orders'], 'label' => 'order waiting for you|orders waiting for you'])</a></li>
                    <li><a href="{{ route('offers.index') }}" @if (request()->routeIs('offers.*')) aria-current="page" @endif class="nav-link inline-flex items-center gap-1.5 rounded-[var(--radius-control)] px-3 py-2 font-semibold relative">Offers @include('partials.nav-badge', ['key' => 'offers', 'count' => $nav['offers'], 'label' => 'offer waiting for you|offers waiting for you'])</a></li>
                    <li><a href="{{ route('listings.mine') }}" @if (request()->routeIs('listings.mine', 'listings.create', 'listings.edit')) aria-current="page" @endif class="nav-link inline-flex items-center gap-1.5 rounded-[var(--radius-control)] px-3 py-2 font-semibold relative">My listings @include('partials.nav-badge', ['key' => 'renew', 'count' => $nav['renew'], 'label' => 'listing to renew|listings to renew'])</a></li>
                    <li><a href="{{ route('wanted.index') }}" @if (request()->routeIs('wanted.*')) aria-current="page" @endif class="nav-link inline-flex items-center gap-1.5 rounded-[var(--radius-control)] px-3 py-2 font-semibold relative">Wanted @include('partials.nav-badge', ['key' => 'wanted', 'count' => $nav['wanted'], 'label' => 'new match|new matches'])</a></li>
                    @if (auth()->user()->isAdmin())
                        <li><a href="{{ route('admin.coupons.index') }}" @if (request()->routeIs('admin.coupons.*')) aria-current="page" @endif class="nav-link inline-flex items-center gap-1.5 rounded-[var(--radius-control)] px-3 py-2 font-semibold relative">Coupons</a></li>
                    @endif
                    <li><a href="{{ route('conversations.index') }}" @if (request()->routeIs('conversations.*')) aria-current="page" @endif class="nav-link inline-flex items-center gap-1.5 rounded-[var(--radius-control)] px-3 py-2 font-semibold relative">Messages @include('partials.nav-badge', ['key' => 'messages', 'count' => $nav['messages'], 'label' => 'unread message|unread messages'])</a></li>
                    @if (auth()->user()->isAdmin())
                        <li><a href="{{ route('admin.reports.index') }}" @if (request()->routeIs('admin.*')) aria-current="page" @endif class="nav-link inline-flex items-center gap-1.5 rounded-[var(--radius-control)] px-3 py-2 font-semibold relative">Admin @include('partials.nav-badge', ['key' => 'admin', 'count' => $nav['admin'], 'label' => 'item waiting for you|items waiting for you'])</a></li>
                    @else
                        <li><a href="{{ route('wallet.show') }}" @if (request()->routeIs('wallet.*')) aria-current="page" @endif class="nav-link inline-flex items-center gap-1.5 rounded-[var(--radius-control)] px-3 py-2 font-semibold relative">Wallet</a></li>
                    @endif
                @endauth
            </ul>

            <div class="mb-[7px] ml-auto hidden items-center gap-4 xl:flex">
                @auth
                    <a href="{{ route('notifications.index') }}" @if (request()->routeIs('notifications.*')) aria-current="page" @endif class="pill pill-dark relative inline-flex items-center gap-1.5 rounded-[var(--radius-control)] p-2 transition-colors duration-300 hover:text-marigold">
                        <span class="sr-only">Notifications</span>
                        <x-icon name="bell" class="size-6" />
                        @include('partials.nav-badge', ['key' => 'notifications', 'count' => $nav['notifications'], 'label' => 'unread notification|unread notifications'])
                    </a>
                    {{-- F14: the wishlist. --}}
                    <a href="{{ route('wishlist.index') }}" @if (request()->routeIs('wishlist.*')) aria-current="page" @endif class="pill pill-dark relative inline-flex items-center rounded-[var(--radius-control)] p-2 transition-colors duration-300 hover:text-marigold">
                        <span class="sr-only">Your wishlist</span>
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" /></svg>
                    </a>
                    <a href="{{ route('cart.index') }}" class="pill pill-dark relative inline-flex items-center rounded-[var(--radius-control)] p-2 transition-colors duration-300 hover:text-marigold">
                        <span class="sr-only">Your cart</span>
                        <x-icon name="cart" class="size-6" />
                        @include('cart.partials.count', ['cartCount' => $cartCount ?? 0])
                    </a>
                    <a href="{{ route('dashboard') }}" title="Dashboard" class="grid size-9 place-items-center rounded-full bg-marigold font-extrabold text-ink ring-2 ring-transparent ring-offset-2 ring-offset-[#16120f] transition-shadow duration-300 hover:ring-marigold focus-visible:ring-marigold focus-visible:outline-none"><span class="sr-only">Dashboard</span><span aria-hidden="true">{{ Str::upper(Str::substr(auth()->user()->name, 0, 1)) }}</span></a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="nav-link pill pill-dark relative rounded-[var(--radius-control)] px-3 py-2 font-semibold hover:text-[#ff6b6b] focus-visible:text-[#ff6b6b]">Log out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="pill pill-dark relative rounded-[var(--radius-control)] px-3 py-2 font-semibold">Log in</a>
                    <a href="{{ route('register') }}" class="btn-paint btn-rani btn-fill-marigold !min-h-10 !py-2 hover:!translate-none">Join free</a>
                @endauth
            </div>

            @auth
                <a href="{{ route('cart.index') }}" class="pill pill-dark relative mb-[7px] ml-auto inline-flex items-center rounded-[var(--radius-control)] p-2 transition-colors duration-300 hover:text-marigold xl:hidden">
                    <span class="sr-only">Your cart</span>
                    <x-icon name="cart" class="size-6" />
                    @include('cart.partials.count', ['cartCount' => $cartCount ?? 0, 'mirror' => true])
                </a>
            @endauth
            <button type="button" class="pill pill-dark relative mb-[7px] inline-flex items-center rounded-[var(--radius-control)] p-2 transition-colors duration-300 hover:text-marigold xl:hidden {{ auth()->check() ? '' : 'ml-auto' }}" :class="open && 'text-marigold'"
                    @click="open = !open" :aria-expanded="open.toString()" aria-controls="mobile-menu">
                <span class="sr-only" x-text="open ? 'Close menu' : 'Open menu'">Open menu</span>
                {{-- Three bars that fold into an X and back. --}}
                <span class="relative block size-6" aria-hidden="true">
                    <span class="absolute inset-x-[3px] top-[6px] h-0.5 rounded-full bg-current transition-[translate,rotate] duration-300 ease-[var(--ease-out-expo)] motion-reduce:transition-none" :class="{ 'translate-y-[5px] rotate-45': open }"></span>
                    <span class="absolute inset-x-[3px] top-[11px] h-0.5 rounded-full bg-current transition-opacity duration-200" :class="{ 'opacity-0': open }"></span>
                    <span class="absolute inset-x-[3px] top-[16px] h-0.5 rounded-full bg-current transition-[translate,rotate] duration-300 ease-[var(--ease-out-expo)] motion-reduce:transition-none" :class="{ '-translate-y-[5px] -rotate-45': open }"></span>
                </span>
                @auth
                    {{-- Phones have no bell: a dot on the menu says something unread is inside (live.js keeps it current). --}}
                    @php $waiting = $nav['messages'] + $nav['notifications'] > 0; @endphp
                    <span data-menu-dot class="contents" @unless ($waiting) hidden @endunless>
                        <span class="absolute -right-0.5 -top-0.5 size-3 rounded-full border-2 border-[#16120f] bg-marigold" aria-hidden="true"></span>
                        <span class="sr-only">, unread messages or notifications</span>
                    </span>
                @endauth
            </button>
        </nav>

        {{-- Scroll progress: a yellow line that follows the navbar edge and its curves (path laid out by app.js). --}}
        <svg class="hood-progress" aria-hidden="true" focusable="false"><defs><pattern id="hood-hazard" patternUnits="userSpaceOnUse" width="18" height="18" patternTransform="rotate(45)"><g class="hazard-slide"><rect x="-18" width="9" height="18" fill="#f7c531" /><rect x="-9" width="9" height="18" fill="#16120f" /><rect width="9" height="18" fill="#f7c531" /><rect x="9" width="9" height="18" fill="#16120f" /></g></pattern><mask id="hood-progress-reveal" maskUnits="userSpaceOnUse" x="0" y="0" width="100%" height="100%"><path class="hood-progress-path" pathLength="1" d="" /></mask></defs><g mask="url(#hood-progress-reveal)"><path class="hood-progress-tape" d="" /><path class="hood-progress-stripes" d="" /></g></svg>

        {{-- A drawer: the whole card slides down from under the navbar (the frame hides what is still tucked up),
             so it is always drawn complete, rounded bottom edge first. The frame lets taps through except on the card. --}}
        <div id="mobile-menu" x-show="open" x-cloak
             x-transition:enter="transition-opacity duration-300 [&>div]:transition-transform [&>div]:duration-300 [&>div]:ease-[cubic-bezier(0.33,1,0.68,1)] motion-reduce:[&>div]:transition-none"
             x-transition:enter-start="[&>div]:-translate-y-full" x-transition:enter-end="[&>div]:translate-y-0"
             x-transition:leave="transition-opacity duration-[250ms] [&>div]:transition-transform [&>div]:duration-[250ms] [&>div]:ease-in motion-reduce:[&>div]:transition-none"
             x-transition:leave-start="[&>div]:translate-y-0" x-transition:leave-end="[&>div]:-translate-y-full"
             class="pointer-events-none absolute inset-x-0 top-full -z-10 overflow-hidden px-2 pb-8 xl:hidden">
        <div class="pointer-events-auto max-h-[calc(100dvh-5rem)] overflow-y-auto rounded-b-[1.25rem] border-2 border-t-0 border-ink bg-plate text-ink shadow-[0_18px_40px_-14px_rgb(22_18_15/0.45)]">
            <ul class="mx-auto flex max-w-7xl flex-col divide-y-2 divide-dashed divide-tin-deep px-4 pb-3 pt-6">
                <li><a @click="open = false" href="{{ route('home') }}#fresh" class="block rounded-[var(--radius-control)] px-3 py-3.5 font-semibold pill relative">Browse</a></li>
                @auth
                    <li><a href="{{ route('recommendations') }}" @if (request()->routeIs('recommendations')) aria-current="page" @endif class="block rounded-[var(--radius-control)] px-3 py-3.5 font-semibold pill relative aria-[current=page]:underline aria-[current=page]:decoration-marigold aria-[current=page]:decoration-[3px] aria-[current=page]:underline-offset-4">For you</a></li>
                @else
                    <li><a @click="open = false" href="{{ route('home') }}#how" class="block rounded-[var(--radius-control)] px-3 py-3.5 font-semibold pill relative">How it works</a></li>
                @endauth
                @auth
                    <li><a href="{{ route('orders.index') }}" @if (request()->routeIs('orders.*')) aria-current="page" @endif class="flex items-center gap-1.5 rounded-[var(--radius-control)] px-3 py-3.5 font-semibold pill relative aria-[current=page]:underline aria-[current=page]:decoration-marigold aria-[current=page]:decoration-[3px] aria-[current=page]:underline-offset-4">Orders @include('partials.nav-badge', ['key' => 'orders', 'count' => $nav['orders'], 'label' => 'order waiting for you|orders waiting for you'])</a></li>
                    <li><a href="{{ route('rentals.index') }}" @if (request()->routeIs('rentals.*')) aria-current="page" @endif class="flex items-center gap-1.5 rounded-[var(--radius-control)] px-3 py-3.5 font-semibold pill relative aria-[current=page]:underline aria-[current=page]:decoration-marigold aria-[current=page]:decoration-[3px] aria-[current=page]:underline-offset-4">Rentals</a></li>
                    <li><a href="{{ route('service-bookings.index') }}" @if (request()->routeIs('service-bookings.*', 'service-slots.*')) aria-current="page" @endif class="flex items-center gap-1.5 rounded-[var(--radius-control)] px-3 py-3.5 font-semibold pill relative aria-[current=page]:underline aria-[current=page]:decoration-marigold aria-[current=page]:decoration-[3px] aria-[current=page]:underline-offset-4">Sessions</a></li>
                    <li><a href="{{ route('offers.index') }}" @if (request()->routeIs('offers.*')) aria-current="page" @endif class="flex items-center gap-1.5 rounded-[var(--radius-control)] px-3 py-3.5 font-semibold pill relative aria-[current=page]:underline aria-[current=page]:decoration-marigold aria-[current=page]:decoration-[3px] aria-[current=page]:underline-offset-4">Offers @include('partials.nav-badge', ['key' => 'offers', 'count' => $nav['offers'], 'label' => 'offer waiting for you|offers waiting for you'])</a></li>
                    <li><a href="{{ route('listings.mine') }}" @if (request()->routeIs('listings.mine', 'listings.create', 'listings.edit')) aria-current="page" @endif class="flex items-center gap-1.5 rounded-[var(--radius-control)] px-3 py-3.5 font-semibold pill relative aria-[current=page]:underline aria-[current=page]:decoration-marigold aria-[current=page]:decoration-[3px] aria-[current=page]:underline-offset-4">My listings @include('partials.nav-badge', ['key' => 'renew', 'count' => $nav['renew'], 'label' => 'listing to renew|listings to renew'])</a></li>
                    <li><a href="{{ route('wanted.index') }}" @if (request()->routeIs('wanted.*')) aria-current="page" @endif class="flex items-center gap-1.5 rounded-[var(--radius-control)] px-3 py-3.5 font-semibold pill relative aria-[current=page]:underline aria-[current=page]:decoration-marigold aria-[current=page]:decoration-[3px] aria-[current=page]:underline-offset-4">Wanted @include('partials.nav-badge', ['key' => 'wanted', 'count' => $nav['wanted'], 'label' => 'new match|new matches'])</a></li>
                    @if (auth()->user()->isAdmin())
                        <li><a href="{{ route('admin.coupons.index') }}" @if (request()->routeIs('admin.coupons.*')) aria-current="page" @endif class="flex items-center gap-1.5 rounded-[var(--radius-control)] px-3 py-3.5 font-semibold pill relative aria-[current=page]:underline aria-[current=page]:decoration-marigold aria-[current=page]:decoration-[3px] aria-[current=page]:underline-offset-4">Coupons</a></li>
                    @endif
                    <li><a href="{{ route('wishlist.index') }}" @if (request()->routeIs('wishlist.*')) aria-current="page" @endif class="flex items-center gap-1.5 rounded-[var(--radius-control)] px-3 py-3.5 font-semibold pill relative aria-[current=page]:underline aria-[current=page]:decoration-marigold aria-[current=page]:decoration-[3px] aria-[current=page]:underline-offset-4">Wishlist</a></li>
                    <li><a href="{{ route('conversations.index') }}" @if (request()->routeIs('conversations.*')) aria-current="page" @endif class="flex items-center gap-1.5 rounded-[var(--radius-control)] px-3 py-3.5 font-semibold pill relative aria-[current=page]:underline aria-[current=page]:decoration-marigold aria-[current=page]:decoration-[3px] aria-[current=page]:underline-offset-4">Messages @include('partials.nav-badge', ['key' => 'messages', 'count' => $nav['messages'], 'label' => 'unread message|unread messages'])</a></li>
                    @if (auth()->user()->isAdmin())
                        <li><a href="{{ route('admin.reports.index') }}" @if (request()->routeIs('admin.*')) aria-current="page" @endif class="flex items-center gap-1.5 rounded-[var(--radius-control)] px-3 py-3.5 font-semibold pill relative aria-[current=page]:underline aria-[current=page]:decoration-marigold aria-[current=page]:decoration-[3px] aria-[current=page]:underline-offset-4">Admin @include('partials.nav-badge', ['key' => 'admin', 'count' => $nav['admin'], 'label' => 'item waiting for you|items waiting for you'])</a></li>
                    @else
                        <li><a href="{{ route('wallet.show') }}" @if (request()->routeIs('wallet.*')) aria-current="page" @endif class="flex items-center gap-1.5 rounded-[var(--radius-control)] px-3 py-3.5 font-semibold pill relative aria-[current=page]:underline aria-[current=page]:decoration-marigold aria-[current=page]:decoration-[3px] aria-[current=page]:underline-offset-4">Wallet</a></li>
                    @endif
                    <li><a href="{{ route('notifications.index') }}" @if (request()->routeIs('notifications.*')) aria-current="page" @endif class="flex items-center gap-1.5 rounded-[var(--radius-control)] px-3 py-3.5 font-semibold pill relative aria-[current=page]:underline aria-[current=page]:decoration-marigold aria-[current=page]:decoration-[3px] aria-[current=page]:underline-offset-4">Notifications @include('partials.nav-badge', ['key' => 'notifications', 'count' => $nav['notifications'], 'label' => 'unread notification|unread notifications'])</a></li>
                @endauth
                @auth
                    <li><a href="{{ route('dashboard') }}" class="block rounded-[var(--radius-control)] px-3 py-3.5 font-semibold pill relative">Dashboard</a></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full rounded-[var(--radius-control)] px-3 py-3.5 text-left font-semibold pill relative">Log out</button>
                        </form>
                    </li>
                @else
                    <li class="grid grid-cols-2 gap-2 pt-3">
                        <a href="{{ route('login') }}" class="btn-paint btn-plate">Log in</a>
                        <a href="{{ route('register') }}" class="btn-paint btn-rani btn-fill-marigold hover:!translate-none">Join free</a>
                    </li>
                @endauth
            </ul>
        </div>
        </div>
    </header>

    @if (session('status'))
        <div class="mx-auto w-full max-w-7xl 2xl:max-w-[90rem] px-4 pt-9 sm:px-6 lg:px-8"> {{-- clears the logo tab that dips below the navbar --}}
            <p class="anim-pop rounded-[var(--radius-control)] border-2 border-ink bg-field px-4 py-2.5 font-semibold text-white" role="status">{{ session('status') }}</p>
        </div>
    @endif

    {{-- Polite announcements for in-place cart updates (screen readers). --}}
    <div id="cart-live" class="sr-only" aria-live="polite"></div>

    {{-- Live updates (resources/js/live.js): short notes when something changes for you, bottom right (bottom on phones). --}}
    <div id="live-toasts" class="pointer-events-none fixed inset-x-0 bottom-4 z-50 flex flex-col items-center gap-2 px-4 sm:inset-x-auto sm:right-6 sm:items-end sm:px-0" aria-live="polite"></div>

    <main id="main" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="border-t-2 border-ink bg-ink text-tin">
        <div class="ornament-band h-4 border-t-0" aria-hidden="true"></div>
        <div class="mx-auto flex max-w-7xl 2xl:max-w-[90rem] flex-col gap-6 px-4 py-10 sm:px-6 md:flex-row md:items-center md:justify-between lg:px-8">
            <div class="flex flex-col gap-3">
                <x-wordmark class="self-start" />
                <p class="max-w-md text-sm text-tin-deep">A student marketplace for buying, selling, renting and booking on campus. Payments run in sandbox test mode; no real money moves.</p>
            </div>
            <ul class="flex flex-wrap gap-x-6 gap-y-2 text-sm font-semibold">
                <li><a href="{{ route('home') }}#fresh" class="link-paint hover:text-marigold">Browse</a></li>
                <li><a href="{{ route('home') }}#how" class="link-paint hover:text-marigold">How it works</a></li>
                @guest
                    <li><a href="{{ route('register') }}" class="link-paint hover:text-marigold">Create account</a></li>
                    <li><a href="{{ route('login') }}" class="link-paint hover:text-marigold">Log in</a></li>
                @endguest
            </ul>
        </div>
    </footer>
</body>
</html>
