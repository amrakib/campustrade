{{--
    F16: the messages of one thread. This region is swapped in place by live updates (resources/js/live.js),
    so it holds no form fields: the text box below it is never thrown away while someone is typing.
    Needs $conversation (with ->messages loaded oldest first).
--}}
@php
    $mine = auth()->id();
    $lastMine = $conversation->messages->where('sender_id', $mine)->last();
@endphp
<div id="chat-thread" data-live="chat:{{ $conversation->id }}" class="flex flex-col gap-3" aria-live="polite">
    @forelse ($conversation->messages as $message)
        @php $isMine = $message->sender_id === $mine; @endphp
        <div class="flex {{ $isMine ? 'justify-end' : 'justify-start' }}" id="message-{{ $message->id }}">
            <div class="max-w-[85%] sm:max-w-[75%]">
                <p class="whitespace-pre-line break-words rounded-[var(--radius-control)] border-2 border-ink px-3.5 py-2.5 {{ $isMine ? 'bg-marigold/40' : 'bg-tin' }}">{{ $message->body }}</p>
                <p class="mt-1 text-xs text-ink-soft {{ $isMine ? 'text-right' : '' }}">
                    <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('j M, g:i a') }}</time>
                    @if ($isMine && $lastMine && $message->id === $lastMine->id && $message->read_at)
                        · Seen
                    @endif
                </p>
            </div>
        </div>
    @empty
        <p class="py-8 text-center text-ink-soft">No messages yet. Say hello and ask about the item.</p>
    @endforelse
</div>
