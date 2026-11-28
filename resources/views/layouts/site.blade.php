<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="campustrade">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#16120f">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name', 'CampusTrade') }}</title>
    <meta name="description" content="{{ $description ?? 'Buy, sell, rent and book services from students on your campus.' }}">
    <script>document.documentElement.classList.add('js')</script>
    <link rel="preload" href="{{ Vite::asset('resources/fonts/bricolage-grotesque-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-dvh flex-col bg-tin font-sans text-ink antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 btn-paint btn-marigold">Skip to content</a>

    <header class="hood sticky top-0 z-40" x-data="{ open: false }" @keydown.escape.window="open = false">
        <nav class="mx-auto flex h-16 max-w-7xl 2xl:max-w-[90rem] items-center gap-6 pl-12 pr-4 sm:px-14 lg:pl-14 lg:px-8" aria-label="Main">
            <a href="{{ route('home') }}" class="hood-tab shrink-0" aria-label="CampusTrade home"><x-wordmark class="vt-wordmark" /><svg class="hood-shoulder is-left" viewBox="0 0 36.5 30" aria-hidden="true" focusable="false"><path fill="#16120f" d="M0 0H36.5V22H36A17.18 17.18 0 0 1 21.05 13.28A24.18 24.18 0 0 0 0 1Z"/><path d="M0 6A19.18 19.18 0 0 1 16.69 15.74A22.18 22.18 0 0 0 36 27H36.5" fill="none" stroke="#b9475f" stroke-width="4"/><path d="M0 2.5A22.68 22.68 0 0 1 19.74 14.01A18.68 18.68 0 0 0 36 23.5H36.5" fill="none" stroke="#f7c531" stroke-width="3"/></svg><svg class="hood-shoulder is-right" viewBox="0 0 36.5 30" aria-hidden="true" focusable="false"><path fill="#16120f" d="M0 0H36.5V22H36A17.18 17.18 0 0 1 21.05 13.28A24.18 24.18 0 0 0 0 1Z"/><path d="M0 6A19.18 19.18 0 0 1 16.69 15.74A22.18 22.18 0 0 0 36 27H36.5" fill="none" stroke="#b9475f" stroke-width="4"/><path d="M0 2.5A22.68 22.68 0 0 1 19.74 14.01A18.68 18.68 0 0 0 36 23.5H36.5" fill="none" stroke="#f7c531" stroke-width="3"/></svg></a>

            <ul class="mb-[7px] hidden items-center gap-1 md:flex">
                <li><a href="{{ route('home') }}#fresh" class="nav-link rounded-[var(--radius-control)] px-3 py-2 font-semibold relative">Browse</a></li>
                <li><a href="{{ route('home') }}#how" class="nav-link rounded-[var(--radius-control)] px-3 py-2 font-semibold relative">How it works</a></li>
                @auth
                    <li><a href="{{ route('orders.index') }}" @if (request()->routeIs('orders.*')) aria-current="page" @endif class="nav-link rounded-[var(--radius-control)] px-3 py-2 font-semibold relative">Orders</a></li>
                    <li><a href="{{ route('listings.mine') }}" @if (request()->routeIs('listings.mine', 'listings.create', 'listings.edit')) aria-current="page" @endif class="nav-link rounded-[var(--radius-control)] px-3 py-2 font-semibold relative">My listings</a></li>
                @endauth
            </ul>

            <div class="mb-[7px] ml-auto hidden items-center gap-4 md:flex">
                @auth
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
                    <a href="{{ route('register') }}" class="btn-paint btn-rani">Join free</a>
                @endauth
            </div>

            @auth
                <a href="{{ route('cart.index') }}" class="pill pill-dark relative mb-[7px] ml-auto inline-flex items-center rounded-[var(--radius-control)] p-2 transition-colors duration-300 hover:text-marigold md:hidden">
                    <span class="sr-only">Your cart</span>
                    <x-icon name="cart" class="size-6" />
                    @include('cart.partials.count', ['cartCount' => $cartCount ?? 0, 'mirror' => true])
                </a>
            @endauth
            <button type="button" class="btn-paint btn-plate mb-[7px] !min-h-10 !px-2.5 md:hidden {{ auth()->check() ? '' : 'ml-auto' }}"
                    @click="open = !open" :aria-expanded="open.toString()" aria-controls="mobile-menu">
                <span class="sr-only" x-text="open ? 'Close menu' : 'Open menu'">Open menu</span>
                <x-icon name="menu" x-show="!open" />
                <x-icon name="close" x-show="open" x-cloak />
            </button>
        </nav>

        {{-- Scroll progress: a yellow line that follows the navbar edge and its curves (path laid out by app.js). --}}
        <svg class="hood-progress" aria-hidden="true" focusable="false"><defs><pattern id="hood-hazard" patternUnits="userSpaceOnUse" width="18" height="18" patternTransform="rotate(45)"><g class="hazard-slide"><rect x="-18" width="9" height="18" fill="#f7c531" /><rect x="-9" width="9" height="18" fill="#16120f" /><rect width="9" height="18" fill="#f7c531" /><rect x="9" width="9" height="18" fill="#16120f" /></g></pattern><mask id="hood-progress-reveal" maskUnits="userSpaceOnUse" x="0" y="0" width="100%" height="100%"><path class="hood-progress-path" pathLength="1" d="" /></mask></defs><g mask="url(#hood-progress-reveal)"><path class="hood-progress-tape" d="" /><path class="hood-progress-stripes" d="" /></g></svg>

        <div id="mobile-menu" x-show="open" x-cloak
             class="anim-drop border-t-2 border-ink bg-plate md:hidden">
            <ul class="mx-auto flex max-w-7xl flex-col gap-1 px-4 py-4">
                <li><a @click="open = false" href="{{ route('home') }}#fresh" class="block rounded-[var(--radius-control)] px-3 py-3 font-semibold pill relative">Browse</a></li>
                <li><a @click="open = false" href="{{ route('home') }}#how" class="block rounded-[var(--radius-control)] px-3 py-3 font-semibold pill relative">How it works</a></li>
                @auth
                    <li><a href="{{ route('orders.index') }}" @if (request()->routeIs('orders.*')) aria-current="page" @endif class="block rounded-[var(--radius-control)] px-3 py-3 font-semibold pill relative aria-[current=page]:underline aria-[current=page]:decoration-marigold aria-[current=page]:decoration-[3px] aria-[current=page]:underline-offset-4">Orders</a></li>
                    <li><a href="{{ route('listings.mine') }}" @if (request()->routeIs('listings.mine', 'listings.create', 'listings.edit')) aria-current="page" @endif class="block rounded-[var(--radius-control)] px-3 py-3 font-semibold pill relative aria-[current=page]:underline aria-[current=page]:decoration-marigold aria-[current=page]:decoration-[3px] aria-[current=page]:underline-offset-4">My listings</a></li>
                @endauth
                @auth
                    <li><a href="{{ route('dashboard') }}" class="block rounded-[var(--radius-control)] px-3 py-3 font-semibold pill relative">Dashboard</a></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full rounded-[var(--radius-control)] px-3 py-3 text-left font-semibold pill relative">Log out</button>
                        </form>
                    </li>
                @else
                    <li class="mt-2 grid grid-cols-2 gap-2">
                        <a href="{{ route('login') }}" class="btn-paint btn-plate">Log in</a>
                        <a href="{{ route('register') }}" class="btn-paint btn-rani">Join free</a>
                    </li>
                @endauth
            </ul>
        </div>
    </header>

    @if (session('status'))
        <div class="mx-auto w-full max-w-7xl 2xl:max-w-[90rem] px-4 pt-9 sm:px-6 lg:px-8"> {{-- clears the logo tab that dips below the navbar --}}
            <p class="anim-pop rounded-[var(--radius-control)] border-2 border-ink bg-field px-4 py-2.5 font-semibold text-white" role="status">{{ session('status') }}</p>
        </div>
    @endif

    {{-- Polite announcements for in-place cart updates (screen readers). --}}
    <div id="cart-live" class="sr-only" aria-live="polite"></div>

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
