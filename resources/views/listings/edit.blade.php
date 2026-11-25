{{-- F1: edit your own listing (details, photo order and framing; the kind of listing is fixed). --}}
<x-site-layout title="Edit listing">
    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 md:py-12 lg:px-8" aria-labelledby="edit-title">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
            <div class="min-w-0">
                <h1 id="edit-title" class="sign-paint text-4xl md:text-5xl">Edit listing</h1>
                <p class="mt-3 flex flex-wrap items-center gap-3 text-ink-soft">
                    <x-listing-status :status="$listing->status" />
                    <span class="truncate">{{ $listing->title }}</span>
                    <span class="text-sm">· {{ ['sale' => 'For sale', 'rent' => 'For rent', 'service' => 'Service'][$listing->type->value] }} (fixed once posted)</span>
                </p>
            </div>
            <a href="{{ route('listings.show', $listing) }}" class="link-paint font-semibold text-cobalt underline">View listing</a>
        </div>

        @include('listings.partials.form', ['listing' => $listing])
    </section>
</x-site-layout>
