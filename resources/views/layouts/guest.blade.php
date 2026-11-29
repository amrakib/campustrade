<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="campustrade">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#16120f">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name', 'CampusTrade') }}</title>
    @include('partials.motion-ready')
    <link rel="preload" href="{{ Vite::asset('resources/fonts/bricolage-grotesque-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-tin font-sans text-ink antialiased">
    <header class="hood relative z-40">
        <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 pl-12 pr-4 sm:px-14 lg:pl-14 lg:px-8" aria-label="Main">
            <a href="{{ route('home') }}" class="hood-tab" aria-label="CampusTrade home"><x-wordmark class="vt-wordmark" /><svg class="hood-shoulder is-left" viewBox="0 0 36.5 30" aria-hidden="true" focusable="false"><path fill="#16120f" d="M0 0H36.5V22H36A17.18 17.18 0 0 1 21.05 13.28A24.18 24.18 0 0 0 0 1Z"/><path d="M0 6A19.18 19.18 0 0 1 16.69 15.74A22.18 22.18 0 0 0 36 27H36.5" fill="none" stroke="#bb3f5a" stroke-width="4"/><path d="M0 2.5A22.68 22.68 0 0 1 19.74 14.01A18.68 18.68 0 0 0 36 23.5H36.5" fill="none" stroke="#f7c531" stroke-width="3"/></svg><svg class="hood-shoulder is-right" viewBox="0 0 36.5 30" aria-hidden="true" focusable="false"><path fill="#16120f" d="M0 0H36.5V22H36A17.18 17.18 0 0 1 21.05 13.28A24.18 24.18 0 0 0 0 1Z"/><path d="M0 6A19.18 19.18 0 0 1 16.69 15.74A22.18 22.18 0 0 0 36 27H36.5" fill="none" stroke="#bb3f5a" stroke-width="4"/><path d="M0 2.5A22.68 22.68 0 0 1 19.74 14.01A18.68 18.68 0 0 0 36 23.5H36.5" fill="none" stroke="#f7c531" stroke-width="3"/></svg></a>
            <a href="{{ route('home') }}#fresh" class="mb-[7px] inline-flex items-center gap-1.5 whitespace-nowrap rounded-[var(--radius-control)] px-3 py-2 font-semibold pill pill-dark relative">
                <span class="hidden sm:inline">Browse listings</span><span class="sm:hidden">Browse</span> <x-icon name="arrow-right" class="size-4" />
            </a>
        </nav>
    </header>

    <div class="relative isolate">
    <x-campus-doodles class="-z-10" />
    <main class="relative mx-auto grid max-w-6xl items-center gap-10 px-4 py-8 sm:px-6 sm:py-12 lg:py-6 lg:min-h-[calc(100dvh-4rem)] lg:grid-cols-[1fr_1.05fr] lg:gap-14 lg:px-8">
        {{-- The promise, shown with the same painted objects the product uses --}}
        <aside class="on-field painted-frame-lg m-rise hidden bg-field p-10 text-field-ink lg:block" style="--d: 100ms" aria-hidden="true">
            <p class="sign-paint text-5xl">One account. Every trade.</p>
            <ul class="mt-10 flex flex-col gap-7 [&_:is(.r-tape,.r-lift,.r-stamp)]:![animation-delay:100ms]" data-reveal>
                <li class="flex items-center gap-5">
                    <div class="relative grid h-16 w-40 shrink-0 place-items-center overflow-hidden">
                        <div class="tape r-tape absolute inset-x-0 top-1/2 h-8 -translate-y-1/2 -rotate-6"></div>
                        <span class="numerals r-lift relative -rotate-6 rounded-md border-2 border-ink bg-white px-2.5 py-0.5 text-sm font-extrabold text-ink">Reserved 15:00</span>
                    </div>
                    <p class="text-lg">Items are held for you while you pay.</p>
                </li>
                <li class="flex items-center gap-5">
                    <div class="grid h-16 w-40 shrink-0 place-items-center">
                        <span class="plate r-lift numerals rotate-2 px-3 py-1.5 text-xl font-extrabold tracking-[0.12em] text-ink">482 913</span>
                    </div>
                    <p class="text-lg">A one-time code confirms every handover.</p>
                </li>
                <li class="flex items-center gap-5">
                    <div class="grid h-16 w-40 shrink-0 place-items-center">
                        <span class="stamp r-stamp px-3 py-1 text-lg">Handed over</span>
                    </div>
                    <p class="text-lg">A sale completes only when the code matches.</p>
                </li>
            </ul>
        </aside>

        <section class="vt-auth-plate plate m-rise w-full max-w-md justify-self-center overflow-hidden lg:max-w-none" style="--d: 100ms">
            <div class="ornament-band h-4 border-t-0" aria-hidden="true"></div>
            <div class="p-6 sm:p-8">
                @isset($heading)
                    <h1 class="sign-paint text-4xl sm:text-[2.625rem]">{{ $heading }}</h1>
                @endisset
                @isset($intro)
                    <p class="mt-3 text-ink-soft">{{ $intro }}</p>
                @endisset
                <div class="mt-7">
                    {{ $slot }}
                </div>
            </div>
        </section>
    </main>
    </div>
</body>
</html>
