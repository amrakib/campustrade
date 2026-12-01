{{--
    F1 My listings: the seller's own board. Each listing is the same plate buyers see,
    with its state painted on (tape while reserved, the stamp once sold, hatching while hidden).
--}}
@php
    use App\Enums\ListingStatus;

    $filters = ['all' => 'All', 'on-sale' => 'On sale', 'reserved' => 'Reserved', 'sold' => 'Sold', 'hidden' => 'Hidden'];
    $empty = [
        'on-sale' => 'Nothing on sale right now.',
        'reserved' => 'Nobody is paying for anything right now.',
        'sold' => 'Nothing sold yet.',
        'hidden' => 'Nothing withdrawn or expired.',
    ];
@endphp
<x-site-layout title="My listings">
    <section id="my-listings" data-live="my-listings {{ $listings->map(fn ($l) => 'listing:'.$l->id)->implode(' ') }}" class="mx-auto max-w-7xl 2xl:max-w-[90rem] px-4 py-10 sm:px-6 md:py-12 lg:px-8" aria-labelledby="mine-title">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
            <h1 id="mine-title" class="sign-paint text-4xl md:text-5xl">My listings</h1>
            @can('create', App\Models\Listing::class)
                <a href="{{ route('listings.create') }}" class="btn-paint btn-rani"><x-icon name="plus" />Post a listing</a>
            @endcan
        </div>

        @if ($counts['all'] > 0)
            <nav class="-mx-4 mb-8 flex gap-2 overflow-x-auto px-4 py-1 max-sm:[scrollbar-width:none] max-sm:[&::-webkit-scrollbar]:hidden sm:mx-0 sm:flex-wrap sm:px-0" aria-label="Filter my listings">
                @foreach ($filters as $key => $label)
                    <a href="{{ route('listings.mine', $key === 'all' ? [] : ['show' => $key]) }}" class="chip" @if ($show === $key) aria-current="true" @endif>
                        {{ $label }}
                        <span class="numerals rounded-full bg-tin-deep px-1.5 text-xs font-bold text-ink">{{ $counts[$key] }}</span>
                    </a>
                @endforeach
            </nav>
        @endif

        @if ($listings->isEmpty())
            <div class="plate mx-auto grid max-w-3xl overflow-hidden sm:grid-cols-[minmax(0,1fr)_14rem]">
                <div class="px-6 py-10 sm:px-8">
                    @if ($counts['all'] === 0)
                        <p class="text-2xl font-extrabold">Nothing posted yet.</p>
                        <p class="mt-2 max-w-[45ch] text-ink-soft">Add a photo, set a price and say where to meet. Your listing goes on the board straight away.</p>
                        @can('create', App\Models\Listing::class)
                            <a href="{{ route('listings.create') }}" class="btn-paint btn-rani mt-6">Post your first listing <x-icon name="arrow-right" /></a>
                        @endcan
                    @else
                        <p class="text-2xl font-extrabold">{{ $empty[$show] }}</p>
                        <a href="{{ route('listings.mine') }}" class="btn-paint btn-plate mt-6">Show all my listings</a>
                    @endif
                </div>
                <div class="ornament-band hidden border-y-0 border-l-2 sm:block" aria-hidden="true"></div>
            </div>
        @else
            <ul class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 lg:gap-6">
                @foreach ($listings as $listing)
                    @php
                        $status = $listing->status;
                        $hidden = in_array($status, [ListingStatus::Withdrawn, ListingStatus::Expired, ListingStatus::Removed], true);
                    @endphp
                    <li class="flex">
                        <x-listing-plate :listing="$listing" class="w-full">
                            <x-slot:overlay>
                                @if ($status === ListingStatus::Reserved)
                                    <div class="absolute inset-x-0 top-1/2 -translate-y-1/2 -rotate-3 scale-110">
                                        <div class="tape flex justify-center py-1.5"><span class="rounded-md border-2 border-ink bg-white px-2.5 py-0.5 text-sm font-extrabold">Reserved</span></div>
                                    </div>
                                @elseif ($status === ListingStatus::Sold)
                                    <div class="absolute inset-0 grid place-items-center"><span class="stamp px-5 py-2 text-2xl">Sold</span></div>
                                @elseif ($hidden)
                                    <div class="hatch-ink absolute inset-0"></div>
                                @endif
                            </x-slot:overlay>
                            <x-slot:footer>
                                <div class="flex items-center justify-between gap-2 border-t-2 border-dashed border-tin-deep pt-3">
                                    <x-listing-status :status="$status" />
                                    <div class="flex items-center gap-2">
                                        @can('renew', $listing)
                                            <form method="POST" action="{{ route('listings.renew', $listing) }}">
                                                @csrf
                                                <button type="submit" class="btn-paint btn-rani !min-h-0 !px-3 !py-1 text-sm hover:!translate-none" aria-label="Renew {{ $listing->title }}">Renew</button>
                                            </form>
                                        @endcan
                                        @can('update', $listing)
                                            <a href="{{ route('listings.edit', $listing) }}" class="btn-paint btn-plate !min-h-0 !px-3 !py-1 text-sm hover:!translate-none">Edit</a>
                                        @endcan
                                    </div>
                                </div>
                            </x-slot:footer>
                        </x-listing-plate>
                    </li>
                @endforeach
            </ul>

            <div class="mt-8">{{ $listings->links() }}</div>
        @endif
    </section>
</x-site-layout>
