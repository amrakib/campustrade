{{--
    F16 Messages: my conversations, newest message first, split like Orders and Offers (all / buying / selling).
    Each row is the item first (students think in items), then who and the last line. Paint only on the unread count.
--}}
<x-site-layout title="Messages">
    <section id="chats" data-live="chats" class="mx-auto max-w-3xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="chats-title">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <h1 id="chats-title" class="sign-paint text-4xl md:text-5xl">Messages</h1>
            <a href="{{ route('home') }}#fresh" class="link-paint font-semibold text-cobalt underline">Keep browsing</a>
        </div>

        <nav class="mb-6 flex flex-wrap gap-2" aria-label="Conversation lists">
            <a href="{{ route('conversations.index') }}" class="chip" @if ($tab === 'all') aria-current="true" @endif>All</a>
            <a href="{{ route('conversations.index', ['tab' => 'buying']) }}" class="chip" @if ($tab === 'buying') aria-current="true" @endif>Buying</a>
            <a href="{{ route('conversations.index', ['tab' => 'selling']) }}" class="chip" @if ($tab === 'selling') aria-current="true" @endif>Selling</a>
        </nav>

        @if ($conversations->isEmpty())
            <div class="plate mx-auto max-w-xl px-6 py-12 text-center">
                <x-icon name="chat" class="mx-auto size-10 text-ink-soft" />
                <p class="mt-4 text-xl font-bold">No messages yet.</p>
                <p class="mt-2 text-pretty text-ink-soft">
                    @if ($tab === 'selling')
                        When a buyer asks about one of your listings, the chat shows up here.
                    @else
                        Open any item and choose "Message seller" to ask about it. When someone writes about your listings, it shows up here.
                    @endif
                </p>
                <a href="{{ route('home') }}#fresh" class="btn-paint btn-rani mt-6">Browse the board <x-icon name="arrow-right" /></a>
            </div>
        @else
            <ul class="flex flex-col gap-3">
                @foreach ($conversations as $conversation)
                    @php
                        $mine = auth()->id();
                        $buying = $conversation->buyer_id === $mine;
                        $other = $buying ? $conversation->seller : $conversation->buyer;
                        $unread = (int) $conversation->unread_count;
                        $cover = $conversation->listing->images->first();
                        $when = $conversation->last_message_at;
                    @endphp
                    <li>
                        <a href="{{ route('conversations.show', $conversation) }}" id="chat-{{ $conversation->id }}"
                           class="plate group flex items-center gap-4 px-4 py-3.5 transition-transform duration-300 ease-[var(--ease-out-expo)] hover:-translate-y-0.5 sm:px-5 motion-reduce:transition-none motion-reduce:hover:translate-y-0">
                            <span class="size-14 shrink-0 overflow-hidden rounded-[var(--radius-control)] border-2 border-ink skeleton-tin" aria-hidden="true">
                                @if ($cover)
                                    <img src="{{ $cover->url() }}" alt="" class="size-full object-cover" style="{{ $cover->cropStyle() }}" loading="lazy">
                                @endif
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-baseline justify-between gap-3">
                                    <span class="truncate font-bold">{{ $conversation->listing->title }}</span>
                                    <time class="numerals shrink-0 text-sm text-ink-soft" datetime="{{ $when->toIso8601String() }}">{{ $when->isToday() ? $when->format('g:i a') : $when->format('j M') }}</time>
                                </span>
                                <span class="block text-sm text-ink-soft">{{ $buying ? 'Buying from' : 'Selling to' }} {{ Str::of($other->name)->before(' ') }}</span>
                                <span class="mt-0.5 flex items-center gap-3">
                                    <span class="min-w-0 flex-1 truncate {{ $unread > 0 ? 'font-bold text-ink' : 'text-ink-soft' }}">@if ((int) $conversation->last_sender_id === $mine)<span class="font-semibold text-ink-soft">You:</span> @endif{{ $conversation->last_body }}</span>
                                    @if ($unread > 0)
                                        <span class="numerals grid min-w-6 shrink-0 place-items-center rounded-full border-2 border-ink bg-marigold px-1.5 text-sm font-extrabold leading-5 text-ink" aria-hidden="true">{{ $unread }}</span>
                                        <span class="sr-only">, {{ $unread }} unread {{ Str::plural('message', $unread) }}</span>
                                    @endif
                                </span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="mt-6">{{ $conversations->links() }}</div>
        @endif
    </section>
</x-site-layout>
