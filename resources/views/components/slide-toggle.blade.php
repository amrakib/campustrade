@props(['label', 'options'])
{{--
    Painted segmented control whose black pill slides to the clicked option at once; the board then loads in
    behind it (each option is a data-fresh-link). $options: [['label', 'href', 'current', 'aria' => optional], ...].
    The server renders the pill in place, so the swapped-in board matches and nothing flickers.
--}}
@php
    $count = count($options);
    $index = max(0, (int) collect($options)->search(fn ($o) => $o['current']));
@endphp
<div x-data="{ i: {{ $index }} }" role="group" aria-label="{{ $label }}"
     {{ $attributes->merge(['class' => 'relative grid rounded-full border-2 border-ink bg-plate p-0.5']) }}
     style="grid-template-columns: repeat({{ $count }}, minmax(0, 1fr))">
    <span aria-hidden="true" class="absolute inset-y-0.5 left-0.5 rounded-full bg-ink transition-[translate] duration-300 ease-[var(--ease-out-expo)] motion-reduce:transition-none"
          style="width: calc((100% - 0.25rem) / {{ $count }}); translate: {{ $index * 100 }}% 0" :style="`width: calc((100% - 0.25rem) / {{ $count }}); translate: ${i * 100}% 0`"></span>
    @foreach ($options as $n => $option)
        <a href="{{ $option['href'] }}" data-fresh-link aria-current="{{ $option['current'] ? 'true' : 'false' }}" @click="i = {{ $n }}"
           @isset($option['aria']) aria-label="{{ $option['aria'] }}" @endisset
           class="relative whitespace-nowrap rounded-full px-3 py-1 text-center text-[0.8125rem] leading-4 font-bold numerals sm:px-3.5 sm:text-sm sm:leading-5 transition-colors duration-300 {{ $option['current'] ? 'text-marigold' : 'text-ink' }}"
           :class="{ 'text-marigold': i === {{ $n }}, 'text-ink': i !== {{ $n }} }">{{ $option['label'] }}</a>
    @endforeach
</div>
