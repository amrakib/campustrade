{{-- F16: one thread. Messages arrive live; the form is a normal POST so it works without JavaScript. --}}
@php
    $field = 'block w-full rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 py-2.5 leading-relaxed text-ink placeholder:text-ink-soft/80 focus:border-ink focus:outline-none focus:ring-0 focus:shadow-[0_0_0_3px_var(--color-cobalt)] aria-[invalid=true]:border-danger aria-[invalid=true]:bg-[#fff6f6]';
    $listing = $conversation->listing;
@endphp
<x-site-layout :title="'Chat with '.Str::of($other->name)->before(' ')">
    <section class="mx-auto max-w-3xl px-4 py-8 sm:px-6 md:py-12 lg:px-8" aria-labelledby="chat-title" x-data="chatScroll">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div class="min-w-0">
                <h1 id="chat-title" class="sign-paint text-3xl md:text-4xl">{{ Str::of($other->name)->before(' ') }}</h1>
                <p class="mt-1 truncate text-ink-soft">
                    About
                    @can('view', $listing)
                        <a href="{{ route('listings.show', $listing) }}" class="link-paint font-semibold text-cobalt underline">{{ $listing->title }}</a>
                    @else
                        <span class="font-semibold text-ink">{{ $listing->title }}</span>
                    @endcan
                </p>
            </div>
            <a href="{{ route('conversations.index') }}" class="link-paint font-semibold text-cobalt underline">All messages</a>
        </div>

        <div class="plate flex flex-col">
            <div x-ref="scroller" class="max-h-[60dvh] min-h-64 overflow-y-auto px-4 py-4 sm:px-5">
                @include('chat.partials.thread')
            </div>

            @can('send', $conversation)
                <form method="POST" action="{{ route('messages.store', $conversation) }}" class="border-t-2 border-dashed border-tin-deep px-4 py-4 sm:px-5">
                    @csrf
                    <label for="message-body" class="sr-only">Your message</label>
                    <textarea id="message-body" name="body" rows="2" maxlength="1000" required
                              aria-invalid="{{ $errors->has('body') ? 'true' : 'false' }}" @error('body') aria-describedby="message-body-error" @enderror
                              x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $el.form.requestSubmit(); }"
                              placeholder="Write a message" class="{{ $field }}">{{ old('body') }}</textarea>
                    <x-input-error id="message-body-error" :messages="$errors->get('body')" class="mt-2" />
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                        <p class="text-sm text-ink-soft">Enter sends. Shift + Enter starts a new line.</p>
                        <button type="submit" class="btn-paint btn-marigold">Send</button>
                    </div>
                </form>
            @else
                <p class="border-t-2 border-dashed border-tin-deep px-5 py-4 text-sm text-ink-soft">You can't send messages right now.</p>
            @endcan
        </div>
    </section>
</x-site-layout>
