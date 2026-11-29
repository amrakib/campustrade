@props(['categories', 'active' => null])
{{-- The hero search's category picker. It stays in step when the board's chips change the category. --}}
<x-paint-select name="category" id="category" label="Category" :value="$active?->slug ?? ''"
                :options="collect([['value' => '', 'label' => 'All categories']])->merge($categories->map(fn ($c) => ['value' => $c->slug, 'label' => $c->name]))->values()->all()"
                x-on:fresh-loaded.window="value = $event.detail.category ?? ''" {{ $attributes }} />
