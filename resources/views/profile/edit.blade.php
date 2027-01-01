{{-- The student's own account: name and email, password, delete. --}}
<x-site-layout title="Profile">
    <section class="mx-auto max-w-3xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="profile-title">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <h1 id="profile-title" class="sign-paint text-4xl md:text-5xl">Profile</h1>
            @unless ($user->isAdmin())
                <a href="{{ route('sellers.show', $user) }}" class="link-paint font-semibold text-cobalt underline">See your public page</a>
            @endunless
        </div>

        <div class="flex flex-col gap-6">
            @include('profile.partials.update-profile-information-form')
            @include('profile.partials.update-password-form')
            @include('profile.partials.delete-user-form')
        </div>
    </section>
</x-site-layout>
