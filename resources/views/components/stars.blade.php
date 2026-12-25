{{-- F18: five stars, filled up to the rating. Screen readers get "4 out of 5". --}}
@props(['rating', 'size' => 'size-4'])
@php $filled = (int) round((float) $rating); @endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-0.5']) }}>
    @for ($i = 1; $i <= 5; $i++)
        <x-icon name="star" class="{{ $size }} {{ $i <= $filled ? 'fill-marigold' : 'fill-transparent' }}" />
    @endfor
    <span class="sr-only">{{ $rating }} out of 5</span>
</span>
