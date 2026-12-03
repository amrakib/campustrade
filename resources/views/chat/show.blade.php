{{--
    F16: one thread, built around the item being traded: the listing strip (photo, price, status, your side of the
    trade) sits above the messages. Messages arrive live; the form is a normal POST so it works without JavaScript.
--}}
@php
    use App\Services\CartSummary;

    $field = 'block w-full resize-none rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 py-2.5 leading-relaxed text-ink placeholder:text-ink-soft focus:border-ink focus:outline-none focus:ring-0 focus:shadow-[0_0_0_3px_var(--color-cobalt)] aria-[invalid=true]:border-danger aria-[invalid=true]:bg-[#fff6f6]';
    $listing = $conversation->listing;
    $cover = $listing->images->first();
    $buying = $conversation->buyer_id === auth()->id();
    $firstName = Str::of($other->name)->before(' ');
    $price = $listing->price !== null
        ? CartSummary::moneyFromDecimal($listing->price)
        : ($listing->daily_rate !== null ? CartSummary::moneyFromDecimal($listing->daily_rate).' a day' : null);
@endphp
<x-site-layout :title="'Chat with '.$firstName">
    <section class="mx-auto max-w-3xl px-4 py-8 sm:px-6 md:py-12 lg:px-8" aria-labelledby="chat-title" x-data="chatScroll">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-x-4 gap-y-2">
            <h1 id="chat-title" class="sign-paint text-3xl md:text-4xl">{{ $firstName }}</h1>
            <a href="{{ route('conversations.index') }}" class="link-paint font-semibold text-cobalt underline">All messages</a>
        </div>

        {{-- The item this chat is about: students settle a trade here, so keep it in view. --}}
        <div class="plate mb-4 flex flex-wrap items-center gap-x-4 gap-y-3 px-4 py-3 sm:px-5">
            <div class="size-14 shrink-0 overflow-hidden rounded-[var(--radius-control)] border-2 border-ink skeleton-tin" aria-hidden="true">
                @if ($cover)
                    <img src="{{ $cover->url() }}" alt="" class="size-full object-cover" style="{{ $cover->cropStyle() }}" loading="lazy">
                @endif
            </div>
            <div class="min-w-0 flex-1 basis-40">
                <p class="truncate font-bold">{{ $listing->title }}</p>
                <p class="text-sm text-ink-soft">
                    {{ $buying ? "You're buying from" : "You're selling to" }} {{ $firstName }}@if ($price) · <span class="numerals font-semibold text-ink">{{ $price }}</span>@endif
                </p>
            </div>
            <div class="flex items-center gap-2">
                <x-listing-status :status="$listing->status" class="!text-xs" />
                @can('view', $listing)
                    <a href="{{ route('listings.show', $listing) }}" class="btn-paint btn-plate !min-h-9 !px-3 !py-1.5 text-sm">View item</a>
                @endcan
            </div>
        </div>

        {{-- Messages sit on the page ground between two dashed rules (not a card inside a card); the reply box is its own plate.
             Phones: the message area stops short of the screen bottom, so the reply box is always in view. --}}
        <div x-ref="scroller" role="log" aria-live="polite" aria-label="Messages with {{ $firstName }}"
             class="max-h-[calc(100dvh-26rem)] min-h-40 overflow-y-auto border-y-2 border-dashed border-tin-deep px-1 py-4 sm:max-h-[60dvh] sm:px-2">
            @include('chat.partials.thread')
        </div>

        <div class="plate mt-4">
            @can('send', $conversation)
                <form method="POST" action="{{ route('messages.store', $conversation) }}" class="px-4 py-3 sm:px-5"
                      x-data="{ busy: false }" @submit="if (busy) { $event.preventDefault(); return } busy = true">
                    @csrf
                    <label for="message-body" class="sr-only">Your message to {{ $firstName }}</label>
                    <div class="flex items-end gap-2">
                        {{-- Enter sends only with a real keyboard, and never mid-word in an input method (Bangla, etc.). --}}
                        <textarea id="message-body" name="body" rows="2" maxlength="1000" required
                                  aria-invalid="{{ $errors->has('body') ? 'true' : 'false' }}" @error('body') aria-describedby="message-body-error" @enderror
                                  x-on:keydown.enter="if (! $event.shiftKey && ! $event.isComposing && matchMedia('(pointer: fine)').matches) { $event.preventDefault(); $el.form.requestSubmit(); }"
                                  placeholder="Write to {{ $firstName }}" class="{{ $field }} min-w-0 flex-1">{{ old('body') }}</textarea>
                        <button type="submit" class="btn-paint btn-marigold shrink-0" :disabled="busy" :aria-busy="busy.toString()">Send</button>
                    </div>
                    <x-input-error id="message-body-error" :messages="$errors->get('body')" class="mt-2" />
                    <p class="mt-2 hidden text-xs text-ink-soft pointer-fine:block">Enter sends. Shift + Enter starts a new line.</p>
                </form>
            @else
                <p class="px-5 py-4 text-sm text-ink-soft">
                    {{ auth()->user()->isSuspended() ? "Your account is suspended, so you can't send messages." : "You can't send messages in this chat." }}
                </p>
            @endcan
        </div>
    </section>
</x-site-layout>
