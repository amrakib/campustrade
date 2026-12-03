{{-- Shared error page in the site's frame: what happened, in plain words, and a way back. --}}
<x-site-layout :title="$title">
    <section class="mx-auto flex max-w-xl flex-col items-center px-4 py-16 text-center sm:px-6 md:py-24" aria-labelledby="error-title">
        <p class="stamp numerals px-4 py-1 text-2xl" aria-hidden="true">{{ $code }}</p>
        <h1 id="error-title" class="sign-paint mt-8 text-4xl md:text-5xl">{{ $title }}</h1>
        <p class="mt-4 max-w-prose text-lg text-ink-soft">{{ $message }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('home') }}#fresh" class="btn-paint btn-rani">Back to the board <x-icon name="arrow-right" /></a>
            @auth
                <a href="{{ route('conversations.index') }}" class="btn-paint btn-plate">Your messages</a>
            @endauth
        </div>
    </section>
</x-site-layout>
