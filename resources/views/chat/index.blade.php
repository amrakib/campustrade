{{-- F16 Messages: my conversations, newest message first. $conversations come from ConversationController::index. --}}
<x-site-layout title="Messages">
    <section id="chats" data-live="chats" class="mx-auto max-w-3xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="chats-title">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <h1 id="chats-title" class="sign-paint text-4xl md:text-5xl">Messages</h1>
            <a href="{{ route('home') }}#fresh" class="link-paint font-semibold text-cobalt underline">Keep browsing</a>
        </div>

        @if ($conversations->isEmpty())
            <div class="plate mx-auto max-w-xl px-6 py-12 text-center">
                <x-icon name="chat" class="mx-auto size-10 text-ink-soft" />
                <p class="mt-4 text-xl font-bold">No messages yet.</p>
                <p class="mt-2 text-ink-soft">Open any item and choose "Message seller" to ask about it. When someone writes to you about your listings, the chat shows up here.</p>
                <a href="{{ route('home') }}#fresh" class="btn-paint btn-rani mt-6">Browse the board <x-icon name="arrow-right" /></a>
            </div>
        @else
            <ul class="flex flex-col gap-3">
                @foreach ($conversations as $conversation)
                    @php
                        $mine = auth()->id();
                        $other = $conversation->buyer_id === $mine ? $conversation->seller : $conversation->buyer;
                        $unread = (int) $conversation->unread_count;
                    @endphp
                    <li>
                        <a href="{{ route('conversations.show', $conversation) }}" id="chat-{{ $conversation->id }}"
                           class="plate flex items-center gap-4 px-5 py-4 transition-colors duration-300 hover:bg-tin">
                            <span class="grid size-11 shrink-0 place-items-center rounded-full border-2 border-ink bg-marigold font-extrabold text-ink" aria-hidden="true">{{ Str::upper(Str::substr($other->name, 0, 1)) }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-baseline justify-between gap-x-3">
                                    <span class="font-bold">{{ Str::of($other->name)->before(' ') }}</span>
                                    <time class="text-sm text-ink-soft" datetime="{{ $conversation->last_message_at->toIso8601String() }}">{{ $conversation->last_message_at->diffForHumans() }}</time>
                                </span>
                                <span class="block truncate text-sm text-ink-soft">{{ $conversation->listing->title }}</span>
                                <span class="block truncate {{ $unread > 0 ? 'font-bold' : 'text-ink-soft' }}">{{ $conversation->last_body }}</span>
                            </span>
                            @if ($unread > 0)
                                <span class="numerals grid min-w-6 shrink-0 place-items-center rounded-full border-2 border-ink bg-marigold px-1.5 text-sm font-extrabold leading-5 text-ink" aria-hidden="true">{{ $unread }}</span>
                                <span class="sr-only">{{ $unread }} unread {{ Str::plural('message', $unread) }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="mt-6">{{ $conversations->links() }}</div>
        @endif
    </section>
</x-site-layout>
