{{--
    F1 listing page. Public for live listings; the owner also sees it while withdrawn, expired or removed.
    State is a material on the photo: tape while reserved, the stamp once sold, hatching while hidden.
--}}
@php
    use App\Enums\ListingStatus;
    use App\Enums\ListingType;
    use App\Services\CartSummary;
    use Illuminate\Support\Str;

    $type = $listing->type;
    $status = $listing->status;
    $images = $listing->images;
    $typeLabel = ['sale' => 'For sale', 'rent' => 'For rent', 'service' => 'Service'][$type->value];
    $typeClass = ['sale' => 'bg-marigold text-ink', 'rent' => 'bg-field text-white', 'service' => 'bg-cobalt text-white'][$type->value];
    $amount = $type === ListingType::Rent ? $listing->daily_rate : $listing->price;
    $unit = ['sale' => null, 'rent' => 'per day', 'service' => 'per session'][$type->value];
    $hidden = in_array($status, [ListingStatus::Withdrawn, ListingStatus::Expired, ListingStatus::Removed], true);
@endphp

<x-site-layout :title="$listing->title" :description="Str::limit($listing->description, 150)">
    <section id="listing" data-live="listing:{{ $listing->id }}" class="mx-auto max-w-6xl px-4 py-8 sm:px-6 md:py-12 lg:px-8" aria-labelledby="listing-title">
        <a href="{{ $isOwner ? route('listings.mine') : route('home').'#fresh' }}" class="link-paint mb-6 inline-flex items-center gap-1.5 font-semibold text-cobalt underline">
            <x-icon name="arrow-right" class="size-4 rotate-180" />{{ $isOwner ? 'My listings' : 'Back to the board' }}
        </a>

        {{-- Phones: photo, then price and actions, then the description. Large screens: photos and description left, price right. --}}
        <div class="grid items-start gap-6 md:grid-cols-[minmax(0,1fr)_19rem] lg:grid-cols-[minmax(0,1fr)_24rem] lg:gap-8">
            {{-- On phones this wrapper dissolves (display: contents) so `order` can slot the price box between photo and description. --}}
            <div class="contents min-w-0 md:flex md:flex-col md:gap-6">
                <div class="plate order-1 min-w-0 overflow-hidden" x-data="{ current: 0 }">
                    <div class="ornament-band h-3 border-t-0" aria-hidden="true"></div>
                    <div class="skeleton-tin relative aspect-[4/3] overflow-hidden border-b-2 border-ink">
                        @forelse ($images as $image)
                            <img src="{{ $image->url() }}" alt="{{ $listing->title }}, photo {{ $loop->iteration }} of {{ $images->count() }}"
                                 x-show="current === {{ $loop->index }}" @if (! $loop->first) x-cloak loading="lazy" @endif decoding="async"
                                 class="anim-fade absolute inset-0 size-full object-cover {{ $hidden ? 'grayscale' : '' }}" style="{{ $image->cropStyle() }}">
                        @empty
                            <div class="grid size-full place-items-center text-ink-soft">
                                <x-icon name="box" class="size-12" /><span class="sr-only">No photo</span>
                            </div>
                        @endforelse

                        @if ($status === ListingStatus::Reserved)
                            <div class="absolute inset-x-0 top-1/2 -translate-y-1/2 -rotate-3 scale-110">
                                <div class="tape anim-tape flex justify-center py-2">
                                    <span class="rounded-md border-2 border-ink bg-white px-3 py-1 text-lg font-extrabold">Reserved</span>
                                </div>
                            </div>
                        @elseif ($status === ListingStatus::Sold)
                            <div class="absolute inset-0 grid place-items-center">
                                <span class="stamp stamp-land px-7 py-3 text-4xl">Sold</span>
                            </div>
                        @elseif ($hidden)
                            <div class="hatch-ink absolute inset-0 grid place-items-center">
                                <span class="plate px-4 py-2 font-bold">Hidden from the board</span>
                            </div>
                        @endif
                    </div>

                    @if ($images->count() > 1)
                        <div class="flex gap-2 overflow-x-auto p-3" role="group" aria-label="Photos">
                            @foreach ($images as $image)
                                <button type="button" @click="current = {{ $loop->index }}" :aria-pressed="(current === {{ $loop->index }}).toString()"
                                        class="relative size-16 shrink-0 overflow-hidden rounded-[var(--radius-control)] border-2 border-ink transition-[translate,box-shadow] duration-200 ease-[var(--ease-out-expo)] hover:-translate-y-px aria-pressed:shadow-[0_0_0_3px_var(--color-marigold)] motion-reduce:transition-none sm:size-20">
                                    <img src="{{ $image->url() }}" alt="" class="size-full object-cover" style="{{ $image->cropStyle() }}" loading="lazy">
                                    <span class="sr-only">Show photo {{ $loop->iteration }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="plate order-3 min-w-0 px-5 py-5 sm:px-6">
                    <h2 class="text-lg font-bold">About this {{ $type === ListingType::Service ? 'service' : 'item' }}</h2>
                    <p class="mt-3 max-w-[65ch] whitespace-pre-line leading-relaxed">{{ $listing->description }}</p>
                </div>
            </div>

            {{-- Price, details and actions --}}
            <aside class="plate order-2 h-fit px-5 py-5 sm:px-6 md:sticky md:top-24 md:order-none" aria-label="Price and actions">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full border-2 border-ink px-2.5 py-0.5 text-xs font-bold {{ $typeClass }}">{{ $typeLabel }}</span>
                    @if ($listing->condition)
                        <span class="rounded-full border-2 border-ink bg-plate px-2.5 py-0.5 text-xs font-semibold">{{ $listing->condition->label() }}</span>
                    @endif
                    @if ($isOwner)
                        <x-listing-status :status="$status" class="ml-auto !text-xs" />
                    @endif
                </div>

                <h1 id="listing-title" class="mt-4 text-2xl font-extrabold leading-tight md:text-3xl">{{ $listing->title }}</h1>

                <p class="numerals mt-4 flex flex-wrap items-baseline gap-x-2">
                    <span class="sign text-4xl">{{ CartSummary::moneyFromDecimal($amount) }}</span>
                    @if ($unit)<span class="font-semibold text-ink-soft">{{ $unit }}</span>@endif
                </p>
                @if ($type === ListingType::Rent)
                    <p class="numerals mt-1 text-ink-soft">+ {{ CartSummary::moneyFromDecimal($listing->deposit_amount) }} refundable deposit</p>
                @endif

                <dl class="mt-5 grid grid-cols-[auto_minmax(0,1fr)] gap-x-4 gap-y-2.5 border-t-2 border-dashed border-tin-deep pt-4 text-sm">
                    <dt class="font-semibold text-ink-soft">Category</dt>
                    <dd>{{ $listing->category->name }}</dd>
                    @if ($listing->pickup_location)
                        <dt class="font-semibold text-ink-soft">Pickup</dt>
                        <dd class="inline-flex items-center gap-1"><x-icon name="pin" class="size-4 shrink-0" />{{ $listing->pickup_location }}</dd>
                    @endif
                    <dt class="font-semibold text-ink-soft">Seller</dt>
                    <dd class="inline-flex flex-wrap items-center gap-x-1.5">
                        <a href="{{ route('sellers.show', $listing->seller) }}" class="link-paint font-semibold text-cobalt underline">{{ Str::of($listing->seller->name)->before(' ') }}</a>
                        @if ($listing->seller->trust_score !== null)
                            <span class="numerals inline-flex items-center gap-0.5 font-semibold"><x-icon name="star" class="size-3.5 fill-marigold" />{{ $listing->seller->trust_score }}</span>
                        @endif
                    </dd>
                    <dt class="font-semibold text-ink-soft">Posted</dt>
                    <dd><time datetime="{{ $listing->created_at->toIso8601String() }}">{{ $listing->created_at->format('j M Y') }}</time></dd>
                    @if ($isOwner && $listing->expires_at && $status === ListingStatus::Active)
                        <dt class="font-semibold text-ink-soft">On the board until</dt>
                        <dd class="numerals"><time datetime="{{ $listing->expires_at->toIso8601String() }}">{{ $listing->expires_at->format('j M Y') }}</time></dd>
                    @endif
                </dl>

                <div class="mt-6 flex flex-col gap-2">
                    @if ($isOwner)
                        @if ($type === ListingType::Service)
                            {{-- F13: the provider publishes the weekly slots students can book. --}}
                            <a href="{{ route('service-slots.index', $listing) }}" class="btn-paint btn-marigold w-full">Manage weekly slots</a>
                        @endif
                        @include('listings.partials.owner-actions')
                    @elseif ($status === ListingStatus::Sold)
                        <p class="rounded-[var(--radius-control)] border-2 border-ink bg-tin px-3 py-2.5 text-sm font-semibold">This has been sold.</p>
                    @elseif ($status === ListingStatus::Reserved)
                        <p class="rounded-[var(--radius-control)] border-2 border-ink bg-marigold/30 px-3 py-2.5 text-sm font-semibold">Someone is paying for this right now. If the payment doesn't go through, it comes back on sale.</p>
                    @elseif ($why = auth()->user()?->tradeBan('trade'))
                        <p class="rounded-[var(--radius-control)] border-2 border-ink bg-tin px-3 py-2.5 text-sm">{{ $why }}</p>
                    @elseif ($type === ListingType::Sale)
                        <x-add-to-cart :listing="$listing" :in-cart="$inCart" />
                    @elseif ($type === ListingType::Rent && $status === ListingStatus::Active)
                        {{-- F11: guests are sent to log in first by the route. --}}
                        <a href="{{ route('rentals.create', $listing) }}" class="btn-paint btn-marigold w-full">Choose rental dates <x-icon name="arrow-right" /></a>
                    @elseif ($type === ListingType::Rent)
                        <p class="rounded-[var(--radius-control)] border-2 border-ink bg-tin px-3 py-2.5 text-sm">This item can't be booked right now.</p>
                    @elseif ($status === ListingStatus::Active)
                        {{-- F13: guests are sent to log in first by the route. --}}
                        <a href="{{ route('service-bookings.create', $listing) }}" class="btn-paint btn-marigold w-full">Book a session <x-icon name="arrow-right" /></a>
                    @else
                        <p class="rounded-[var(--radius-control)] border-2 border-ink bg-tin px-3 py-2.5 text-sm">This service can't be booked right now.</p>
                    @endif

                    {{-- F16: ask the seller directly. Hidden for the seller, guests, suspended students and closed listings. --}}
                    @can('start', [\App\Models\Conversation::class, $listing])
                        <form method="POST" action="{{ route('conversations.start', $listing) }}">
                            @csrf
                            <button type="submit" class="btn-paint btn-plate w-full"><x-icon name="chat" class="size-5" /> Message seller</button>
                        </form>
                    @endcan

                    {{-- F14: save it; we notify you if the price drops or it is sold. Hidden for the seller. --}}
                    <x-wishlist-button :listing="$listing" :saved="$isSaved" />

                    {{-- F19: tell the moderators about a listing that breaks the rules --}}
                    @auth
                        @if (! $isOwner && ! auth()->user()->isAdmin())
                            <a href="{{ route('reports.create', ['type' => 'listing', 'id' => $listing->id]) }}" class="link-paint self-center text-sm font-semibold text-ink-soft underline">Report this listing</a>
                        @endif
                    @endauth
                </div>
                @include('offers.partials.panel')
            </aside>
        </div>
    </section>

    <x-listing-questions :listing="$listing" />

    {{-- F5: same category and type, within 30% of the price (RecommendationService::similarTo). --}}
    @if ($similar->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 pb-12 sm:px-6 md:pb-16 lg:px-8" aria-labelledby="similar-title">
            <h2 id="similar-title" class="mb-5 text-2xl font-extrabold">Similar items</h2>
            <ul class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($similar as $item)
                    <li class="flex"><x-listing-plate :listing="$item" class="w-full" /></li>
                @endforeach
            </ul>
        </section>
    @endif
</x-site-layout>
