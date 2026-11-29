@props(['name', 'id', 'label', 'options', 'value' => '', 'prefix' => null, 'compact' => false, 'autosubmit' => true, 'bordered' => false])
{{--
    Painted picker (replaces the browser's native select menu). $options: [['value' => ..., 'label' => ...], ...].
    Keyboard: Enter/Space/Down opens, Up/Down move, Enter picks, Esc closes.
    Picking an option submits the surrounding form right away, unless :autosubmit="false" (e.g. inside a form with other fields).
    bordered: white with an ink border, to sit beside the regular form inputs.
--}}
@php
    $current = collect($options)->firstWhere('value', $value) ?? $options[0];
@endphp
<div x-data="paintSelect(@js($options), @js($value), @js($autosubmit))" {{ $attributes->merge(['class' => 'relative']) }}
     @click.outside="close()" @keydown.escape.prevent.stop="close(true)">
    <input type="hidden" name="{{ $name }}" :value="value" value="{{ $value }}">

    <button type="button" id="{{ $id }}" x-ref="button" @click="toggle()"
            @keydown.arrow-down.prevent="openList()" @keydown.arrow-up.prevent="openList()"
            aria-haspopup="listbox" :aria-expanded="open.toString()" aria-controls="{{ $id }}-list"
            aria-label="{{ $label }}"
            class="step-btn relative flex {{ $compact ? 'h-9 rounded-xl text-sm' : 'h-12 rounded-[var(--radius-control)]' }} w-full items-center justify-between gap-2 {{ $bordered ? 'border-2 border-ink bg-white' : 'bg-tin' }} pl-3 pr-2.5 text-left font-semibold">
        <span class="truncate">
            @if ($prefix)<span class="mr-1 font-medium text-ink-soft">{{ $prefix }}</span>@endif
            <span x-text="label">{{ $current['label'] }}</span>
        </span>
        <svg class="size-5 shrink-0 transition-transform duration-300 ease-[var(--ease-out-expo)]" :class="open && 'rotate-180'"
             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
    </button>

    <ul id="{{ $id }}-list" x-ref="list" x-show="open" x-cloak role="listbox" tabindex="-1" aria-label="{{ $label }}"
        :aria-activedescendant="'{{ $id }}-option-' + active"
        @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
        @keydown.home.prevent="active = 0" @keydown.end.prevent="active = options.length - 1"
        @keydown.enter.prevent="choose(active)" @keydown.space.prevent="choose(active)" @keydown.tab="close()"
        :class="up ? 'bottom-full mb-2 origin-bottom' : 'top-full mt-2 origin-top'"
        class="anim-pop absolute left-0 right-0 z-30 max-h-80 [scrollbar-width:thin] [scrollbar-color:var(--color-ink-soft)_transparent] overflow-auto rounded-[var(--radius-plate)] border-2 border-ink bg-plate p-1.5 shadow-[0_18px_40px_-14px_rgb(22_18_15/0.45)] sm:min-w-56">
        <template x-for="(option, i) in options" :key="option.value">
            <li :id="'{{ $id }}-option-' + i" role="option" :aria-selected="(option.value === value).toString()"
                @click="choose(i)" @mouseenter="active = i"
                class="flex cursor-pointer items-center justify-between gap-3 rounded-[var(--radius-control)] px-3 {{ $compact ? 'py-2 text-sm' : 'py-2.5' }} font-semibold transition-colors duration-150"
                :class="{ 'bg-ink text-marigold': active === i, 'text-ink': active !== i }">
                <span x-text="option.label"></span>
                <svg x-show="option.value === value" class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10" /></svg>
            </li>
        </template>
    </ul>
</div>
