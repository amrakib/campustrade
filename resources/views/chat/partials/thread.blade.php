{{--
    F16: the messages of one thread, oldest first, with a divider per day. This region is swapped in place by live
    updates (resources/js/live.js), so it holds no form fields and no live region of its own: the stable wrapper in
    chat/show announces new messages. Bubbles are white and tin, both ink-outlined; which side they sit on says who wrote.
--}}
@php
    $mine = auth()->id();
    $lastMine = $conversation->messages->where('sender_id', $mine)->last();
    $day = null;
@endphp
<div id="chat-thread" data-live="chat:{{ $conversation->id }}" class="flex flex-col gap-2.5">
    @forelse ($conversation->messages as $message)
        @php
            $isMine = $message->sender_id === $mine;
            $at = $message->created_at;
        @endphp
        @if ($day !== $at->toDateString())
            @php $day = $at->toDateString(); @endphp
            <p class="my-2 flex items-center gap-3 text-xs font-semibold text-ink-soft first:mt-0">
                <span class="h-0.5 flex-1 bg-tin-deep" aria-hidden="true"></span>
                <time class="numerals" datetime="{{ $at->toDateString() }}">{{ $at->isToday() ? 'Today' : ($at->isYesterday() ? 'Yesterday' : $at->format('j M')) }}</time>
                <span class="h-0.5 flex-1 bg-tin-deep" aria-hidden="true"></span>
            </p>
        @endif
        <div class="flex {{ $isMine ? 'justify-end' : 'justify-start' }}" id="message-{{ $message->id }}">
            <div class="flex max-w-[85%] flex-col sm:max-w-[75%] {{ $isMine ? 'items-end' : 'items-start' }}">
                <p class="whitespace-pre-line break-words rounded-[var(--radius-control)] border-2 border-ink px-3.5 py-2 leading-snug {{ $isMine ? 'bg-tin-deep' : 'bg-plate' }} shadow-[0_6px_18px_-12px_rgb(22_18_15/0.35)]"><span class="sr-only">{{ $isMine ? 'You' : Str::of($other->name)->before(' ') }}: </span>{{ $message->body }}</p>
                <p class="mt-1 text-xs text-ink-soft">
                    <time class="numerals" datetime="{{ $at->toIso8601String() }}">{{ $at->format('g:i a') }}</time>
                    @if ($isMine && $lastMine && $message->id === $lastMine->id && $message->read_at)
                        · <span class="font-semibold text-ink">Seen</span>
                    @endif
                </p>
            </div>
        </div>
    @empty
        <p class="py-8 text-center text-ink-soft">No messages yet. Say hello and ask about the item.</p>
    @endforelse
</div>
