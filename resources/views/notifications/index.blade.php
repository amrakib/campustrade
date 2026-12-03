{{--
    F17 Notification centre: offers, orders, meetups, messages and more, newest first, grouped by day.
    Unread is marked with a material and a word (the ink "New" tag, like a selected chip), never by tint alone.
    Each row is one big button: it marks the alert read and goes where it points.
--}}
<x-site-layout title="Notifications">
    <section id="notifications" data-live="notifications" class="mx-auto max-w-3xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="notifications-title">
        <h1 id="notifications-title" class="sign-paint mb-6 text-4xl md:text-5xl">Notifications</h1>

        <div class="mb-6 flex flex-wrap items-center gap-2">
            <nav class="flex gap-2" aria-label="Notification lists">
                <a href="{{ route('notifications.index') }}" class="chip" @if ($filter === 'all') aria-current="true" @endif>All</a>
                <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" class="chip" @if ($filter === 'unread') aria-current="true" @endif>Unread @if ($unread > 0)<span class="numerals">({{ $unread }})</span>@endif</a>
            </nav>
            @if ($unread > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}" class="ml-auto">
                    @csrf
                    <button type="submit" class="btn-paint btn-plate numerals !min-h-9 !py-1.5 text-sm">Mark all as read ({{ $unread }})</button>
                </form>
            @endif
        </div>

        @if ($notifications->isEmpty())
            <div class="plate mx-auto max-w-xl px-6 py-12 text-center">
                <x-icon name="bell" class="mx-auto size-10 text-ink-soft" />
                <p class="mt-4 text-xl font-bold">{{ $filter === 'unread' ? 'Nothing unread.' : 'No notifications yet.' }}</p>
                <p class="mt-2 text-pretty text-ink-soft">
                    @if ($filter === 'unread')
                        You're all caught up. <a href="{{ route('notifications.index') }}" class="link-paint font-semibold text-cobalt underline">See all notifications</a>
                    @else
                        Offers, orders, meetups and messages show up here.
                    @endif
                </p>
            </div>
        @else
            @php $day = null; @endphp
            <ul class="flex flex-col gap-3">
                @foreach ($notifications as $notification)
                    @php
                        $item = $presenter->present($notification);
                        $isUnread = $notification->read_at === null;
                        $at = $notification->created_at;
                    @endphp
                    @if ($day !== $at->toDateString())
                        @php $day = $at->toDateString(); @endphp
                        <li class="{{ $loop->first ? '' : 'mt-3' }}">
                            <h2 class="text-sm font-bold text-ink-soft"><time class="numerals" datetime="{{ $day }}">{{ $at->isToday() ? 'Today' : ($at->isYesterday() ? 'Yesterday' : $at->format('j M Y')) }}</time></h2>
                        </li>
                    @endif
                    <li id="notification-{{ $notification->id }}">
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            <button type="submit"
                                    class="plate group flex w-full items-start gap-4 px-4 py-3.5 text-left transition-transform duration-300 ease-[var(--ease-out-expo)] hover:-translate-y-0.5 focus-visible:outline-none focus-visible:shadow-[0_0_0_3px_var(--color-cobalt)] sm:px-5 motion-reduce:transition-none motion-reduce:hover:translate-y-0">
                                <span class="mt-0.5 grid size-10 shrink-0 place-items-center rounded-full border-2 border-ink bg-tin" aria-hidden="true">
                                    <x-icon :name="$item['icon']" class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-start justify-between gap-3">
                                        <span class="numerals min-w-0 {{ $isUnread ? 'font-extrabold' : 'font-semibold' }}">{{ $item['title'] }}</span>
                                        {{-- The tag sits with the time, so a long title never pushes it onto a line of its own. --}}
                                        <span class="flex shrink-0 items-center gap-2">
                                            @if ($isUnread)
                                                <span class="rounded-full border-2 border-ink bg-ink px-2 text-xs font-bold leading-5 text-marigold">New</span>
                                            @endif
                                            <time class="numerals text-sm text-ink-soft" datetime="{{ $at->toIso8601String() }}">{{ $at->format('g:i a') }}</time>
                                        </span>
                                    </span>
                                    @if ($item['body'] !== '')
                                        <span class="numerals mt-0.5 block break-words {{ $isUnread ? 'text-ink' : 'text-ink-soft' }}">{{ $item['body'] }}</span>
                                    @endif
                                    <span class="mt-2 inline-flex items-center gap-1 text-sm font-semibold text-cobalt underline decoration-2 underline-offset-4 group-hover:decoration-marigold">
                                        {{ $item['url'] ? 'Open' : 'Mark as read' }}
                                        @if ($item['url'])<x-icon name="arrow-right" class="size-4" />@endif
                                    </span>
                                </span>
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>

            <div class="mt-6">{{ $notifications->links() }}</div>
        @endif
    </section>
</x-site-layout>
