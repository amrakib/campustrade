<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="campustrade">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0b6e4f">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name', 'CampusTrade') }}</title>
    <meta name="description" content="{{ $description ?? 'Buy, sell, rent and book services from students on your campus.' }}">
    <script>document.documentElement.classList.add('js')</script>
    <link rel="preload" href="{{ Vite::asset('resources/fonts/bricolage-grotesque-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-tin font-sans text-ink antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 btn-paint btn-marigold">Skip to content</a>

    <header class="hood sticky top-0 z-40" x-data="{ open: false }" @keydown.escape.window="open = false">
        <nav class="mx-auto flex h-16 max-w-7xl items-center gap-6 px-4 sm:px-6 lg:px-8" aria-label="Main">
            <a href="{{ route('home') }}" class="shrink-0" aria-label="CampusTrade home"><x-wordmark class="vt-wordmark" /></a>

            <ul class="hidden items-center gap-1 md:flex">
                <li><a href="{{ route('home') }}#fresh" class="rounded-[var(--radius-control)] px-3 py-2 font-semibold pill pill-dark relative">Browse</a></li>
                <li><a href="{{ route('home') }}#how" class="rounded-[var(--radius-control)] px-3 py-2 font-semibold pill pill-dark relative">How it works</a></li>
            </ul>

            <div class="ml-auto hidden items-center gap-2 md:flex">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-paint btn-plate">Dashboard</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="pill pill-dark relative rounded-[var(--radius-control)] px-3 py-2 font-semibold">Log out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="pill pill-dark relative rounded-[var(--radius-control)] px-3 py-2 font-semibold">Log in</a>
                    <a href="{{ route('register') }}" class="btn-paint btn-rani">Join free</a>
                @endauth
            </div>

            <button type="button" class="btn-paint btn-plate ml-auto !min-h-10 !px-2.5 md:hidden"
                    @click="open = !open" :aria-expanded="open.toString()" aria-controls="mobile-menu">
                <span class="sr-only" x-text="open ? 'Close menu' : 'Open menu'">Open menu</span>
                <x-icon name="menu" x-show="!open" />
                <x-icon name="close" x-show="open" x-cloak />
            </button>
        </nav>

        <div id="mobile-menu" x-show="open" x-cloak
             class="anim-drop border-t-2 border-ink bg-plate md:hidden">
            <ul class="mx-auto flex max-w-7xl flex-col gap-1 px-4 py-4">
                <li><a @click="open = false" href="{{ route('home') }}#fresh" class="block rounded-[var(--radius-control)] px-3 py-3 font-semibold pill relative">Browse</a></li>
                <li><a @click="open = false" href="{{ route('home') }}#how" class="block rounded-[var(--radius-control)] px-3 py-3 font-semibold pill relative">How it works</a></li>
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
    <div class="scroll-tape tape" aria-hidden="true"></div>

    <main id="main">
        {{ $slot }}
    </main>

    <footer class="border-t-2 border-ink bg-ink text-tin">
        <div class="ornament-band h-4 border-t-0" aria-hidden="true"></div>
        <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 py-10 sm:px-6 md:flex-row md:items-center md:justify-between lg:px-8">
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
