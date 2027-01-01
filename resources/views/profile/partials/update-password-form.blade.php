<div class="plate px-5 py-6 sm:px-6">
    <h2 class="text-lg font-bold">Password</h2>
    <p class="mt-1 text-sm text-ink-soft">Use a long password that you don't use anywhere else.</p>

    <form method="POST" action="{{ route('password.update') }}" class="mt-5 flex flex-col gap-5">
        @csrf
        @method('put')

        @foreach ([['current_password', 'Current password', 'current-password'], ['password', 'New password', 'new-password'], ['password_confirmation', 'New password again', 'new-password']] as [$name, $label, $autocomplete])
            <div>
                <x-input-label :for="'update_'.$name" :value="$label" />
                <x-password-input :id="'update_'.$name" :name="$name" :autocomplete="$autocomplete" :invalid="$errors->updatePassword->has($name)" />
                <x-input-error :messages="$errors->updatePassword->get($name)" />
            </div>
        @endforeach

        <x-primary-button class="self-start">Change password</x-primary-button>
    </form>
</div>
