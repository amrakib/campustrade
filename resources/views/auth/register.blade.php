<x-guest-layout title="Create account">
    <x-slot:heading>Join CampusTrade</x-slot:heading>
    <x-slot:intro>Use your university email. It takes a minute, and browsing stays free without an account.</x-slot:intro>

    @include('auth.partials.google')

    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-4"
          x-data="{ busy: false }" @submit="busy = true">
        @csrf

        <div>
            <x-input-label for="name" value="Full name" />
            <x-text-input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="name"
                          :aria-invalid="$errors->has('name') ? 'true' : 'false'" />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" value="University email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username"
                          placeholder="you@university.edu" aria-describedby="email-hint"
                          :aria-invalid="$errors->has('email') ? 'true' : 'false'" />
            <p id="email-hint" class="mt-1.5 text-sm text-ink-soft">Use the address your university gave you.</p>
            <x-input-error :messages="$errors->get('email')" />
        </div>

        {{-- The two passwords side by side on wider screens, so the whole form fits without scrolling. --}}
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <x-input-label for="password" value="Password" />
                <x-password-input id="password" name="password" autocomplete="new-password" :invalid="$errors->has('password')" />
                <p class="mt-1.5 text-sm text-ink-soft">At least 8 characters.</p>
                <x-input-error :messages="$errors->get('password')" />
            </div>

            <div>
                <x-input-label for="password_confirmation" value="Confirm password" />
                <x-password-input id="password_confirmation" name="password_confirmation" autocomplete="new-password" :invalid="$errors->has('password_confirmation')" />
                <x-input-error :messages="$errors->get('password_confirmation')" />
            </div>
        </div>

        <x-primary-button class="h-12 w-full text-base" ::disabled="busy" ::aria-busy="busy.toString()">
            <svg x-show="busy" x-cloak class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" stroke-dasharray="40 20" /></svg>
            <span x-text="busy ? 'Creating account…' : 'Create account'">Create account</span>
        </x-primary-button>
    </form>

    <p class="mt-7 border-t-2 border-dashed border-tin-deep pt-5 text-center">
        Already have an account?
        <a href="{{ route('login') }}" class="link-paint font-bold text-cobalt underline underline-offset-4">Log in</a>
    </p>
</x-guest-layout>
