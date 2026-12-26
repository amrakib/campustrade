{{-- F14 Wishlist: everything the student saved, newest first. Price drops and sales arrive as notifications. --}}
@php
    use App\Enums\ListingStatus;
    use App\Enums\ListingType;
    use App\Services\CartSummary;
@endphp

<x-site-layout title="Your wishlist">
    <section id="wishlist" class="mx-auto max-w-5xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="wishlist-title">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <h1 id="wishlist-title" class="sign-paint text-4xl md:text-5xl">Your wishlist</h1>
            <a href="{{ route('home') }}#fresh" class="link-paint font-semibold text-cobalt underline">Keep browsing</a>
        </div>

        @if (session('status'))
            <p class="mb-4 rounded-[var(--radius-control)] border-2 border-ink bg-marigold/30 px-3 py-2.5 text-sm font-semibold" role="status">{{ session('status') }}</p>
        @endif

        @if ($listings->isEmpty())
            <div class="plate mx-auto max-w-xl px-6 py-12 text-center">
                <p class="text-xl font-bold">Nothing saved yet.</p>
                <p class="mt-2 text-ink-soft">Tap <strong>Save to wishlist</strong> on a listing. We will notify you if its price drops or it is sold.</p>
                <a href="{{ route('home') }}#fresh" class="btn-paint btn-rani mt-6">Browse the board <x-icon name="arrow-right" /></a>
            </div>
        @else
            <ul class="flex flex-col gap-4">
                @foreach ($listings as $listing)
                    @php
                        $gone = in_array($listing->status, [ListingStatus::Withdrawn, ListingStatus::Expired, ListingStatus::Removed], true);
                        $isRent = $listing->type === ListingType::Rent;
                        $cover = $listing->images->first();
                    @endphp
                    <li class="plate flex flex-wrap items-center gap-x-5 gap-y-3 px-5 py-4">
                        <div class="size-16 shrink-0 overflow-hidden rounded-[var(--radius-control)] border-2 border-ink skeleton-tin" aria-hidden="true">
                            @if ($cover)
                                <img src="{{ $cover->url() }}" alt="" class="size-full object-cover {{ $gone ? 'grayscale' : '' }}" style="{{ $cover->cropStyle() }}" loading="lazy">
                            @endif
                        </div>

                        <div class="min-w-0 flex-1">
                            @if ($gone)
                                <p class="font-bold">{{ $listing->title }}</p>
                                <p class="text-sm text-ink-soft">No longer on the board.</p>
                            @else
                                <a href="{{ route('listings.show', $listing) }}" class="font-bold hover:underline">{{ $listing->title }}</a>
                            @endif
                            <p class="numerals mt-1">
                                <span class="font-extrabold">{{ CartSummary::moneyFromDecimal($isRent ? $listing->daily_rate : $listing->price) }}</span>
                                @if ($isRent)<span class="text-ink-soft"> per day</span>@elseif ($listing->type === ListingType::Service)<span class="text-ink-soft"> per session</span>@endif
                            </p>
                        </div>

                        <x-listing-status :status="$listing->status" class="!text-xs" />

                        <form method="POST" action="{{ route('wishlist.destroy', $listing) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-paint btn-plate !min-h-10 !py-2">Remove<span class="sr-only"> {{ $listing->title }} from your wishlist</span></button>
                        </form>
                    </li>
                @endforeach
            </ul>

            <div class="mt-6">{{ $listings->links() }}</div>
        @endif
    </section>
</x-site-layout>
