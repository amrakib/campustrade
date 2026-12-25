{{-- F18: a seller's public page: trust score and the reviews behind it. --}}
<x-site-layout :title="Str::of($seller->name)->before(' ').' · reviews'">
    <section class="mx-auto max-w-3xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="seller-title">
        <div class="plate px-6 py-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 id="seller-title" class="sign-paint text-4xl md:text-5xl">{{ Str::of($seller->name)->before(' ') }}</h1>
                    <p class="mt-2 text-sm text-ink-soft">Member since {{ $seller->created_at->format('M Y') }}</p>
                </div>
                <div class="text-right">
                    @if ($seller->trust_score !== null)
                        <p class="numerals text-4xl font-extrabold">{{ $seller->trust_score }}<span class="text-lg font-bold text-ink-soft"> / 5</span></p>
                        <x-stars :rating="$seller->trust_score" size="size-5" class="mt-1" />
                        <p class="mt-1 text-sm text-ink-soft">Trust score from {{ $seller->reviews_count }} {{ Str::plural('review', $seller->reviews_count) }}</p>
                    @else
                        <p class="text-lg font-bold">No reviews yet</p>
                        <p class="mt-1 text-sm text-ink-soft">The trust score appears after the first review.</p>
                    @endif
                </div>
            </div>
            <p class="mt-4 border-t-2 border-dashed border-tin-deep pt-3 text-xs text-ink-soft">
                The trust score is weighted towards the middle until a seller has several reviews, so one lucky rating can't inflate it.
            </p>
        </div>

        <h2 class="mb-3 mt-8 text-xl font-bold">Reviews</h2>
        @if ($reviews->isEmpty())
            <div class="plate px-6 py-10 text-center">
                <x-icon name="star" class="mx-auto size-10 text-ink-soft" />
                <p class="mt-3 font-bold">Nothing here yet.</p>
                <p class="mt-1 text-ink-soft">Reviews appear after a buyer completes an order with this seller.</p>
            </div>
        @else
            <ul class="flex flex-col gap-3">
                @foreach ($reviews as $review)
                    <li class="plate px-5 py-4">
                        <p class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                            <span class="flex items-center gap-2"><x-stars :rating="$review->rating" /> <span class="font-bold">{{ Str::of($review->reviewer->name)->before(' ') }}</span></span>
                            <time class="text-sm text-ink-soft" datetime="{{ $review->created_at->toIso8601String() }}">{{ $review->created_at->format('j M Y') }}</time>
                        </p>
                        @if ($review->comment)
                            <p class="mt-2 whitespace-pre-line break-words">{{ $review->comment }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="mt-6">{{ $reviews->links() }}</div>
        @endif

        @auth
            @if (auth()->id() !== $seller->id && ! auth()->user()->isAdmin())
                <p class="mt-8 text-center text-sm">
                    <a href="{{ route('reports.create', ['type' => 'user', 'id' => $seller->id]) }}" class="link-paint font-semibold text-ink-soft underline">Report this student</a>
                </p>
            @endif
        @endauth
    </section>
</x-site-layout>
