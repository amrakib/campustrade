{{-- F17 Notification centre: offers, orders, meetups, messages and more, newest first. --}}
<x-site-layout title="Notifications">
    <section id="notifications" data-live="notifications" class="mx-auto max-w-3xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="notifications-title">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <h1 id="notifications-title" class="sign-paint text-4xl md:text-5xl">Notifications</h1>
            @if ($unread > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn-paint btn-plate !min-h-9 !py-1.5 text-sm">Mark all as read ({{ $unread }})</button>
                </form>
            @endif
        </div>

        <nav class="mb-6 flex gap-2" aria-label="Notification lists">
            <a href="{{ route('notifications.index') }}" class="chip" @if ($filter === 'all') aria-current="true" @endif>All</a>
            <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" class="chip" @if ($filter === 'unread') aria-current="true" @endif>Unread</a>
        </nav>

        @if ($notifications->isEmpty())
            <div class="plate mx-auto max-w-xl px-6 py-12 text-center">
                <x-icon name="bell" class="mx-auto size-10 text-ink-soft" />
                <p class="mt-4 text-xl font-bold">{{ $filter === 'unread' ? 'Nothing unread.' : 'No notifications yet.' }}</p>
                <p class="mt-2 text-ink-soft">Offers, orders, meetups and messages show up here, and we email them to you too.</p>
            </div>
        @else
            <ul class="flex flex-col gap-3">
                @foreach ($notifications as $notification)
                    @php
                        $item = $presenter->present($notification);
                        $isUnread = $notification->read_at === null;
                    @endphp
                    <li class="plate flex items-start gap-4 px-5 py-4 {{ $isUnread ? 'bg-marigold/15' : '' }}" id="notification-{{ $notification->id }}">
                        <span class="mt-0.5 grid size-10 shrink-0 place-items-center rounded-full border-2 border-ink {{ $isUnread ? 'bg-marigold' : 'bg-tin' }}" aria-hidden="true">
                            <x-icon :name="$item['icon']" class="size-5" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="flex flex-wrap items-baseline justify-between gap-x-3">
                                <span class="font-bold">{{ $item['title'] }}@if ($isUnread)<span class="sr-only"> (unread)</span>@endif</span>
                                <time class="text-sm text-ink-soft" datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->diffForHumans() }}</time>
                            </p>
                            @if ($item['body'] !== '')
                                <p class="mt-0.5 break-words text-ink-soft">{{ $item['body'] }}</p>
                            @endif
                            <div class="mt-2 flex flex-wrap items-center gap-3">
                                {{-- One button: marks it read and goes to what it is about (or stays here when it points nowhere). --}}
                                <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                    @csrf
                                    <button type="submit" class="link-paint font-semibold text-cobalt underline">
                                        {{ $item['url'] ? ($isUnread ? 'Open and mark read' : 'Open') : 'Mark as read' }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="mt-6">{{ $notifications->links() }}</div>
        @endif
    </section>
</x-site-layout>
