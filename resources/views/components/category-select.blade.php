@props(['categories', 'active' => null])
{{--
    Painted category picker (replaces the browser's native select menu).
    Keyboard: Enter/Space/Down opens, Up/Down move, Enter picks, Esc closes.
    Picking a category applies the filter right away.
--}}
@php
    $options = collect([['value' => '', 'label' => 'All categories']])
        ->merge($categories->map(fn ($c) => ['value' => $c->slug, 'label' => $c->name]))
        ->values();
@endphp
<div x-data="categorySelect(@js($options), @js($active?->slug ?? ''))" {{ $attributes->merge(['class' => 'relative']) }}
     @click.outside="close()" @keydown.escape.prevent.stop="close(true)" @fresh-loaded.window="sync($event.detail.category)">
    <input type="hidden" name="category" :value="value" value="{{ $active?->slug }}">

    <button type="button" id="category" x-ref="button" @click="toggle()"
            @keydown.arrow-down.prevent="openList()" @keydown.arrow-up.prevent="openList()"
            aria-haspopup="listbox" :aria-expanded="open.toString()" aria-controls="category-list"
            aria-label="Category"
            class="step-btn relative flex h-12 w-full items-center justify-between gap-2 rounded-[var(--radius-control)] bg-tin pl-3 pr-2.5 text-left font-semibold">
        <span class="truncate" x-text="label">{{ $active?->name ?? 'All categories' }}</span>
        <svg class="size-5 shrink-0 transition-transform duration-300 ease-[var(--ease-out-expo)]" :class="open && 'rotate-180'"
             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
    </button>

    <ul id="category-list" x-ref="list" x-show="open" x-cloak role="listbox" tabindex="-1" aria-label="Categories"
        :aria-activedescendant="'category-option-' + active"
        @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
        @keydown.home.prevent="active = 0" @keydown.end.prevent="active = options.length - 1"
        @keydown.enter.prevent="choose(active)" @keydown.space.prevent="choose(active)" @keydown.tab="close()"
        :class="up ? 'bottom-full mb-2 origin-bottom' : 'top-full mt-2 origin-top'"
        class="anim-pop absolute left-0 right-0 z-30 max-h-80 [scrollbar-width:thin] [scrollbar-color:var(--color-ink-soft)_transparent] overflow-auto rounded-[var(--radius-plate)] border-2 border-ink bg-plate p-1.5 shadow-[0_18px_40px_-14px_rgb(22_18_15/0.45)] sm:min-w-56">
        <template x-for="(option, i) in options" :key="option.value">
            <li :id="'category-option-' + i" role="option" :aria-selected="(option.value === value).toString()"
                @click="choose(i)" @mouseenter="active = i"
                class="flex cursor-pointer items-center justify-between gap-3 rounded-[var(--radius-control)] px-3 py-2.5 font-semibold transition-colors duration-150"
                :class="{ 'bg-ink text-marigold': active === i, 'text-ink': active !== i }">
                <span x-text="option.label"></span>
                <svg x-show="option.value === value" class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10" /></svg>
            </li>
        </template>
    </ul>
</div>
