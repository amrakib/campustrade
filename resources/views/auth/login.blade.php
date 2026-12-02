<x-guest-layout title="Log in">
    <x-slot:heading>Welcome back</x-slot:heading>
    <x-slot:intro>Log in to buy, sell, rent and book on campus.</x-slot:intro>

    <x-auth-session-status class="mb-5" :status="session('status')" />

    @include('auth.partials.google')

    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-5"
          x-data="{ busy: false }" @submit="busy = true">
        @csrf

        <div>
            <x-input-label for="email" value="University email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus
                          autocomplete="username" placeholder="you@university.edu"
                          :aria-invalid="$errors->has('email') ? 'true' : 'false'" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <div class="mb-1.5 flex items-baseline justify-between gap-3">
                <x-input-label for="password" value="Password" class="!mb-0" />
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-sm font-semibold text-cobalt underline-offset-4 hover:underline">Forgot it?</a>
                @endif
            </div>
            <x-password-input id="password" name="password" autocomplete="current-password" :invalid="$errors->has('password')" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <label for="remember_me" class="inline-flex cursor-pointer items-center gap-2.5 self-start">
            <input id="remember_me" type="checkbox" name="remember"
                   class="size-5 rounded border-2 border-ink text-rani focus:ring-cobalt">
            <span class="font-medium">Keep me logged in</span>
        </label>

        <x-primary-button class="h-12 w-full text-base" ::disabled="busy" ::aria-busy="busy.toString()">
            <svg x-show="busy" x-cloak class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" stroke-dasharray="40 20" /></svg>
            <span x-text="busy ? 'Logging in…' : 'Log in'">Log in</span>
        </x-primary-button>
    </form>

    <p class="mt-7 border-t-2 border-dashed border-tin-deep pt-5 text-center">
        New to CampusTrade?
        <a href="{{ route('register') }}" class="link-paint font-bold text-cobalt underline underline-offset-4">Create an account</a>
    </p>
</x-guest-layout>
