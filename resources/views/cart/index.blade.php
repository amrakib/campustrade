<x-site-layout title="Your cart">
    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="cart-title">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-3">
            <h1 id="cart-title" class="sign-paint m-paint text-5xl md:text-6xl">Your cart</h1>
            <a href="{{ route('home') }}#fresh" class="link-paint font-semibold text-cobalt underline">Keep browsing</a>
        </div>

        @include('cart.partials.board', ['summary' => $summary])
    </section>
</x-site-layout>
