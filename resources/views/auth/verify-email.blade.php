<x-guest-layout title="Verify email">
    <x-slot:heading>Check your email</x-slot:heading>
    <div class="mb-5 text-ink-soft">
        We sent a link to <strong class="font-semibold text-ink">{{ auth()->user()->email }}</strong>. Open it to start buying and selling.
        Nothing yet? Check your spam folder, or send it again. Wrong address? <a href="{{ route('profile.edit') }}" class="font-semibold text-cobalt underline underline-offset-4">Fix it in your profile</a>.
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-field">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <div>
                <x-primary-button>
                    {{ __('Resend Verification Email') }}
                </x-primary-button>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="font-semibold text-cobalt underline underline-offset-4">
                {{ __('Log Out') }}
            </button>
        </form>
    </div>
</x-guest-layout>
