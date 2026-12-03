{{-- F5 For You: listings like the ones this student has opened (RecommendationService::forYou). --}}
<x-site-layout title="For you">
    <section class="mx-auto max-w-7xl 2xl:max-w-[90rem] px-4 py-10 sm:px-6 md:py-12 lg:px-8" aria-labelledby="for-you-title">
        <div class="mb-8">
            <h1 id="for-you-title" class="sign-paint text-4xl md:text-5xl">For you</h1>
            <p class="mt-3 max-w-[60ch] text-ink-soft">Picked from the categories and prices of listings you've opened. Your own listings never show here.</p>
        </div>

        @if ($listings->isEmpty())
            <div class="plate mx-auto max-w-xl px-6 py-12 text-center">
                <x-icon name="search" class="mx-auto size-10 text-ink-soft" />
                @if ($hasHistory)
                    <p class="mt-4 text-xl font-bold">Nothing new like what you've looked at.</p>
                    <p class="mt-2 text-ink-soft">New listings show up here as soon as they're posted.</p>
                @else
                    <p class="mt-4 text-xl font-bold">Open a few listings first.</p>
                    <p class="mt-2 text-ink-soft">We'll suggest more like the ones you look at.</p>
                @endif
                <a href="{{ route('home') }}#fresh" class="btn-paint btn-rani mt-6">Browse listings <x-icon name="arrow-right" /></a>
            </div>
        @else
            <ul class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 lg:gap-6">
                @foreach ($listings as $listing)
                    <li class="flex"><x-listing-plate :listing="$listing" class="w-full" /></li>
                @endforeach
            </ul>
        @endif
    </section>
</x-site-layout>
