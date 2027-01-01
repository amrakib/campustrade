{{-- F19: suspended accounts, with the way back. --}}
<x-site-layout title="Suspended accounts">
    <section class="mx-auto max-w-5xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="users-title">
        <h1 id="users-title" class="sign-paint mb-6 text-4xl md:text-5xl">Suspended students</h1>
        @include('admin.partials.nav', ['current' => 'users'])
        @error('unsuspend')<x-input-error :messages="[$message]" class="mb-3" />@enderror

        @if ($users->isEmpty())
            <div class="plate px-6 py-12 text-center"><p class="text-xl font-bold">No suspended accounts.</p></div>
        @else
            <ul class="flex flex-col gap-3">
                @foreach ($users as $user)
                    <li class="plate flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                        <div class="min-w-0">
                            <p class="font-bold">{{ $user->name }}</p>
                            <p class="text-sm text-ink-soft">Suspended {{ $user->suspended_at->format('j M Y') }}@if ($user->suspension_reason): {{ $user->suspension_reason }}@endif</p>
                        </div>
                        <form method="POST" action="{{ route('admin.users.unsuspend', $user) }}">
                            @csrf
                            <button type="submit" class="btn-paint btn-plate !min-h-10 !py-2 text-sm">Lift suspension</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <div class="mt-6">{{ $users->links() }}</div>
        @endif
    </section>
</x-site-layout>
