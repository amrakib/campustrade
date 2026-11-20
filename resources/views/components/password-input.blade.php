@props(['id', 'name', 'autocomplete' => 'current-password', 'invalid' => false])
{{-- Password field with a show/hide toggle. Works as a plain password field without JavaScript. --}}
<div class="relative" x-data="{ show: false }">
    <x-text-input :id="$id" :name="$name" type="password" ::type="show ? 'text' : 'password'"
                  :autocomplete="$autocomplete" :aria-invalid="$invalid ? 'true' : 'false'" class="pr-20" required />
    <button type="button" @click="show = !show" x-cloak x-show="true"
            class="absolute right-1.5 top-1/2 -translate-y-1/2 rounded-md px-2.5 py-1.5 text-sm font-bold text-cobalt hover:bg-tin"
            :aria-pressed="show.toString()" aria-controls="{{ $id }}">
        <span x-text="show ? 'Hide' : 'Show'">Show</span>
        <span class="sr-only">password</span>
    </button>
</div>
