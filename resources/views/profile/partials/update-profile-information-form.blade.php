<div class="plate px-5 py-6 sm:px-6">
    <h2 class="text-lg font-bold">Your details</h2>
    <p class="mt-1 text-sm text-ink-soft">Other students see your name. A new email must be a university address, and you verify it again.</p>

    <form method="POST" action="{{ route('profile.update') }}" class="mt-5 flex flex-col gap-5">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" value="Name" />
            <x-text-input id="name" name="name" type="text" :value="old('name', $user->name)" :aria-invalid="$errors->has('name') ? 'true' : 'false'" required autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" name="email" type="email" :value="old('email', $user->email)" :aria-invalid="$errors->has('email') ? 'true' : 'false'" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />

            @unless ($user->hasVerifiedEmail())
                <p class="mt-2 text-sm font-semibold">
                    This email is not verified yet.
                    <button form="send-verification" class="text-cobalt underline underline-offset-4">Send the link again</button>
                </p>
            @endunless
        </div>

        <x-primary-button class="self-start">Save</x-primary-button>
    </form>

    <form id="send-verification" method="POST" action="{{ route('verification.send') }}">@csrf</form>
</div>
