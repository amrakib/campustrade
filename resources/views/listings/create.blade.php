{{-- F1: post a new listing. --}}
<x-site-layout title="Post a listing">
    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 md:py-12 lg:px-8" aria-labelledby="post-title">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
            <h1 id="post-title" class="sign-paint text-4xl md:text-5xl">Post a listing</h1>
            <a href="{{ route('listings.mine') }}" class="link-paint font-semibold text-cobalt underline">My listings</a>
        </div>

        @include('listings.partials.form', ['listing' => null])
    </section>
</x-site-layout>
