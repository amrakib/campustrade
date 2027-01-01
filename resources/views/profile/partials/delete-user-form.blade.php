<div class="plate px-5 py-6 sm:px-6">
    <h2 class="text-lg font-bold">Delete account</h2>
    <p class="mt-1 text-sm text-ink-soft">This removes your account and your listings for good. An account with payments or orders can't be deleted, because the other student needs the record.</p>

    <x-danger-button type="button" class="mt-5" x-data="" x-on:click="$dispatch('open-modal', 'confirm-user-deletion')">Delete account</x-danger-button>

    <x-modal name="confirm-user-deletion" label="Delete your account?" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="POST" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-bold">Delete your account?</h2>
            <p class="mt-1 text-sm text-ink-soft">This can't be undone. Enter your password to confirm.</p>

            <div class="mt-5">
                <x-input-label for="delete_password" value="Password" />
                <x-password-input id="delete_password" name="password" :invalid="$errors->userDeletion->has('password')" />
                <x-input-error :messages="$errors->userDeletion->get('password')" />
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">Keep my account</x-secondary-button>
                <x-danger-button>Delete account</x-danger-button>
            </div>
        </form>
    </x-modal>
</div>
