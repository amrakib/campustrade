{{--
    F1 listing form, shared by posting and editing ($listing is null when posting).
    Beside the form, the card as the board will show it. The card is also the framing tool:
    step through the photos with ‹ ›, drag a photo to position it, and zoom with the slider.
    Phones: photos, then the card, then the details. Fields for other types are hidden and disabled,
    so they are never sent. Without JavaScript every field shows, photos upload in the order chosen,
    stay centred, and removal uses checkboxes.
--}}
@php
    use App\Http\Requests\ListingRequest;
    use Illuminate\Support\Str;

    $editing = $listing !== null;
    $type = old('type', $listing?->type->value ?? 'sale');
    $removed = array_map('intval', (array) old('remove_photos', []));
    $images = $editing ? $listing->images->reject(fn ($image) => in_array($image->id, $removed, true))->values() : collect();
    $types = [
        'sale' => ['Sell', 'Textbooks, gadgets, furniture: sold once, collected on campus.'],
        'rent' => ['Rent out', 'Charged per day, with a deposit you refund when it comes back.'],
        'service' => ['Offer a service', 'Tutoring, repairs or help, priced per session.'],
    ];
    // Amounts as the seller reads them: 1,200 (and 1,200.50 when there are poisha).
    $amount = function ($value) {
        if (! is_numeric($value)) {
            return $value;
        }
        $formatted = number_format((float) $value, 2, '.', ',');

        return str_ends_with($formatted, '.00') ? substr($formatted, 0, -3) : $formatted;
    };
    $fields = [
        'title' => old('title', $listing?->title) ?? '',
        'category_id' => (string) old('category_id', $listing?->category_id),
        'condition' => old('condition', $listing?->condition?->value) ?? '',
        'pickup_location' => old('pickup_location', $listing?->pickup_location) ?? '',
        'price' => $amount(old('price', $listing?->price)) ?? '',
        'daily_rate' => $amount(old('daily_rate', $listing?->daily_rate)) ?? '',
        'deposit_amount' => $amount(old('deposit_amount', $listing?->deposit_amount)) ?? '',
    ];
    $state = [
        'type' => $type,
        'max' => ListingRequest::MAX_PHOTOS,
        'photos' => $images->map(fn ($image) => ['id' => $image->id, 'url' => $image->url(), 'x' => $image->focus_x, 'y' => $image->focus_y, 'z' => $image->zoom])->all(),
        'removed' => $removed,
        'fields' => $fields,
        'categories' => $categories->mapWithKeys(fn ($c) => [(string) $c->id => $c->name])->all(),
        'conditions' => $conditions,
        'seller' => Str::of(auth()->user()->name)->before(' ')->toString(),
    ];
    $field = 'field-input h-12 w-full rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 text-base font-medium text-ink placeholder:text-ink-soft/80 focus:border-ink focus:outline-none focus:ring-0 focus:shadow-[0_0_0_3px_var(--color-cobalt)] aria-[invalid=true]:border-danger aria-[invalid=true]:bg-[#fff6f6]';
    $invalid = fn (string $name) => $errors->has($name) ? 'true' : 'false';
    $roundButton = 'grid size-9 place-items-center rounded-full border-2 border-ink bg-plate transition-[translate,box-shadow] duration-200 ease-[var(--ease-out-expo)] hover:-translate-y-px hover:shadow-[0_8px_14px_-8px_rgb(22_18_15/0.5)] active:translate-y-px motion-reduce:transition-none';
@endphp

<form method="POST" action="{{ $editing ? route('listings.update', $listing) : route('listings.store') }}" enctype="multipart/form-data" novalidate
      x-data="listingForm(@js($state))" @submit="send($event)"
      class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_24rem] lg:gap-x-8">
    @csrf
    @if ($editing) @method('PUT') @endif

    {{-- Order, framing and zoom of the photos, sent with the form. --}}
    <template x-for="(item, index) in items" :key="item.key">
        <span hidden>
            <input type="hidden" :name="`layout[${index}][ref]`" :value="ref(item)">
            <input type="hidden" :name="`layout[${index}][x]`" :value="item.x">
            <input type="hidden" :name="`layout[${index}][y]`" :value="item.y">
            <input type="hidden" :name="`layout[${index}][z]`" :value="item.z">
        </span>
    </template>
    <template x-for="id in removedIds" :key="id">
        <input type="hidden" name="remove_photos[]" :value="id">
    </template>

    {{-- Kind of listing and photos --}}
    <div class="plate order-1 min-w-0 overflow-hidden lg:col-start-1">
        <div class="ornament-band h-3 border-t-0" aria-hidden="true"></div>

        @unless ($editing)
            {{-- The site's sliding ink marker (as on the landing demo). --}}
            <fieldset class="flex flex-col gap-2 border-b-2 border-dashed border-tin-deep px-5 py-5 sm:px-7">
                <legend class="sr-only">What are you offering?</legend>
                <div class="plate relative grid grid-cols-3 p-1 shadow-none">
                    <span aria-hidden="true" class="absolute inset-y-1 left-1 hidden w-[calc((100%-0.5rem)/3)] rounded-[calc(var(--radius-plate)-6px)] bg-ink transition-transform duration-300 ease-[var(--ease-out-expo)] motion-reduce:transition-none [.js_&]:block"
                          :style="{ transform: 'translateX(' + (['sale', 'rent', 'service'].indexOf(type) * 100) + '%)' }"></span>
                    @foreach ($types as $value => [$label])
                        <label class="step-btn relative z-10 flex min-h-11 cursor-pointer items-center justify-center rounded-[calc(var(--radius-plate)-6px)] px-2 py-2 text-center text-sm font-bold leading-tight transition-colors duration-200 has-[:checked]:underline has-[:focus-visible]:shadow-[0_0_0_3px_var(--color-cobalt)] sm:text-base [.js_&]:has-[:checked]:text-marigold [.js_&]:has-[:checked]:no-underline"
                               :class="type === '{{ $value }}' && 'is-current'">
                            <input type="radio" name="type" value="{{ $value }}" x-model="type" class="sr-only" @checked($type === $value)>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                <p class="text-sm text-ink-soft" aria-live="polite">
                    @foreach ($types as $value => [, $hint])
                        <span x-show="type === '{{ $value }}'" @if ($type !== $value) x-cloak @endif>{{ $hint }}</span>
                    @endforeach
                </p>
                <x-input-error :messages="$errors->get('type')" class="!mt-0" />
            </fieldset>
        @endunless

        <fieldset class="flex flex-col gap-3 px-5 py-5 sm:px-7" aria-describedby="photos-hint">
            <legend class="sr-only">Photos</legend>
            <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                <h2 class="text-lg font-bold" aria-hidden="true">Photos</h2>
                <p class="numerals text-sm font-semibold text-ink-soft" aria-live="polite"><span x-text="items.length">{{ $images->count() }}</span> of {{ ListingRequest::MAX_PHOTOS }}</p>
            </div>
            <p id="photos-hint" class="-mt-2 text-sm text-ink-soft">
                <span class="[.js_&]:hidden">Up to {{ ListingRequest::MAX_PHOTOS }} JPG, PNG or WebP photos. The first is the cover.</span>
                <span class="hidden [.js_&]:inline">Drag to reorder; the first is the cover. Frame and zoom each one on the card.</span>
            </p>

            {{-- With JavaScript: the photo strip --}}
            <ul class="hidden grid-cols-3 gap-3 sm:grid-cols-5 [.js_&]:grid" role="list" aria-label="Photo order">
                <template x-for="(item, index) in items" :key="item.key">
                    <li class="relative" draggable="true"
                        @dragstart="dragFrom = index; $event.dataTransfer.effectAllowed = 'move'"
                        @dragenter.prevent="dragOver = index" @dragover.prevent @drop.prevent="dropOn(index)"
                        @dragend="dragFrom = null; dragOver = null">
                        <button type="button" @click="active = index" :aria-pressed="(active === index).toString()"
                                :aria-label="'Photo ' + (index + 1) + (index === 0 ? ', the cover' : '') + '. Show it on the card to frame it.'"
                                class="group relative block aspect-square w-full cursor-grab overflow-hidden rounded-[var(--radius-control)] border-2 border-ink bg-tin transition-[translate,box-shadow] duration-200 ease-[var(--ease-out-expo)] hover:-translate-y-0.5 hover:shadow-[0_8px_14px_-8px_rgb(22_18_15/0.5)] active:cursor-grabbing motion-reduce:transition-none"
                                :class="{ '!shadow-[0_0_0_3px_var(--color-marigold)]': active === index, 'outline-dashed outline-2 outline-offset-2 outline-ink': dragOver === index && dragFrom !== index }">
                            <img :src="item.url" alt="" draggable="false" :style="cropStyle(item)" class="size-full object-cover">
                            <span x-show="dragFrom === index" class="hatch-ink absolute inset-0" aria-hidden="true"></span>
                            <span x-show="index === 0" class="absolute bottom-1.5 left-1.5 rounded-full border-2 border-ink bg-marigold px-2 py-0.5 text-[0.7rem] font-bold">Cover</span>
                        </button>
                        <button type="button" @click="removeAt(index)" :aria-label="'Remove photo ' + (index + 1)"
                                class="absolute right-1.5 top-1.5 grid size-7 place-items-center rounded-full border-2 border-ink bg-plate transition-[rotate,color] duration-300 ease-[var(--ease-out-expo)] hover:rotate-90 hover:text-danger motion-reduce:transition-none">
                            <x-icon name="close" class="size-4" />
                        </button>
                    </li>
                </template>

                <li x-show="slots > 0 || preparing">
                    <label for="photos" class="hatch-tin group flex aspect-square cursor-pointer flex-col items-center justify-center gap-1 rounded-[var(--radius-control)] border-2 border-dashed border-ink text-center font-bold transition-[translate,box-shadow] duration-200 ease-[var(--ease-out-expo)] hover:-translate-y-0.5 hover:shadow-[0_8px_14px_-8px_rgb(22_18_15/0.5)] has-[:focus-visible]:shadow-[0_0_0_3px_var(--color-cobalt)] motion-reduce:transition-none">
                        <span class="grid size-9 place-items-center rounded-full border-2 border-ink bg-plate transition-transform duration-300 ease-[var(--ease-out-expo)] group-hover:rotate-90 motion-reduce:transition-none">
                            <svg x-show="preparing" x-cloak class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" stroke-dasharray="40 20" /></svg>
                            <x-icon name="plus" class="size-5" x-show="!preparing" />
                        </span>
                        <span class="rounded-full bg-plate/90 px-2 text-xs sm:text-sm" x-text="preparing ? 'Preparing…' : (items.length ? 'Add more' : 'Add photos')">Add photos</span>
                    </label>
                </li>
            </ul>

            {{-- Without JavaScript: tick the photos to remove --}}
            @if ($images->isNotEmpty())
                <ul class="grid grid-cols-3 gap-3 sm:grid-cols-5 [.js_&]:hidden" role="list">
                    @foreach ($images as $image)
                        <li>
                            <label class="relative block aspect-square overflow-hidden rounded-[var(--radius-control)] border-2 border-ink">
                                <img src="{{ $image->url() }}" alt="Photo {{ $loop->iteration }}" class="size-full object-cover" style="{{ $image->cropStyle() }}">
                                <span class="absolute inset-x-1.5 bottom-1.5 flex items-center gap-1.5 rounded-full border-2 border-ink bg-plate px-2 py-0.5 text-xs font-bold">
                                    <input type="checkbox" name="remove_photos[]" value="{{ $image->id }}"> Remove
                                </span>
                            </label>
                        </li>
                    @endforeach
                </ul>
            @endif

            <input id="photos" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple x-ref="photoInput"
                   @change="addPhotos($event)" class="block text-sm [.js_&]:sr-only" aria-describedby="photos-hint"
                   aria-invalid="{{ $errors->has('photos') || $errors->has('photos.*') ? 'true' : 'false' }}">

            @if (! $editing && $errors->any() && ! $errors->has('photos'))
                <p x-show="items.length === 0" class="text-sm font-semibold text-danger">Add your photos again: the browser can't keep them after an error.</p>
            @endif
            <p x-show="photoError" x-cloak x-text="photoError" class="anim-nudge text-sm font-semibold text-danger" role="alert"></p>
            <x-input-error :messages="$errors->get('photos')" class="!mt-0" />
            <x-input-error :messages="collect($errors->get('photos.*'))->merge($errors->get('layout.*'))->flatten()->unique()->all()" class="!mt-0" />
        </fieldset>
    </div>

    {{-- The card as the board will show it; also where each photo is framed and zoomed. --}}
    <aside class="order-2 flex flex-col gap-3 lg:sticky lg:top-24 lg:col-start-2 lg:row-span-3 lg:row-start-1" aria-label="Preview on the board">
        <p class="flex items-center gap-2 text-sm font-bold">
            <span class="size-2.5 rounded-full border-2 border-ink bg-marigold" aria-hidden="true"></span>
            On the board
        </p>
        <article class="plate relative flex flex-col overflow-hidden">
            <div class="ornament-band h-3 border-t-0" aria-hidden="true"></div>
            <div x-ref="frame" :tabindex="current ? 0 : -1" role="group" aria-roledescription="photo framer"
                 :aria-label="current ? 'Photo ' + (active + 1) + ' of ' + items.length + '. Drag, or use the arrow keys, to choose what shows.' : 'No photo yet'"
                 @pointerdown="startPan($event)" @pointermove="pan($event)" @pointerup="endPan()" @pointercancel="endPan()" @lostpointercapture="endPan()"
                 @keydown.arrow-left.prevent="nudge(-1, 0)" @keydown.arrow-right.prevent="nudge(1, 0)"
                 @keydown.arrow-up.prevent="nudge(0, -1)" @keydown.arrow-down.prevent="nudge(0, 1)"
                 class="skeleton-tin relative aspect-[4/3] touch-none select-none overflow-hidden border-b-2 border-ink focus-visible:shadow-[inset_0_0_0_3px_var(--color-cobalt)] focus-visible:outline-none"
                 :class="current && (panning ? 'cursor-grabbing' : 'cursor-grab')">
                <img x-ref="frameImg" x-show="current" :src="current?.url" alt="" draggable="false" :style="cropStyle(current)" class="pointer-events-none size-full object-cover">
                <div x-show="!current" class="grid size-full place-items-center text-ink-soft">
                    <span class="flex flex-col items-center gap-1 text-sm font-semibold"><x-icon name="box" class="size-10" />Your cover photo</span>
                </div>
                {{-- Rule-of-thirds guides while dragging, like a viewfinder. --}}
                <span x-show="panning" class="pointer-events-none absolute inset-0 bg-[linear-gradient(to_right,transparent_33.2%,rgb(255_255_255/0.7)_33.2%_33.5%,transparent_33.5%_66.5%,rgb(255_255_255/0.7)_66.5%_66.8%,transparent_66.8%),linear-gradient(to_bottom,transparent_33.2%,rgb(255_255_255/0.7)_33.2%_33.5%,transparent_33.5%_66.5%,rgb(255_255_255/0.7)_66.5%_66.8%,transparent_66.8%)]" aria-hidden="true"></span>

                <span class="pointer-events-none absolute left-3 top-3 rounded-full border-2 border-ink px-2.5 py-0.5 text-xs font-bold"
                      :class="{ 'bg-marigold text-ink': type === 'sale', 'bg-field text-white': type === 'rent', 'bg-cobalt text-white': type === 'service' }"
                      x-text="{ sale: 'For sale', rent: 'For rent', service: 'Service' }[type]">For sale</span>
                <span x-show="type !== 'service' && conditions[fields.condition]" x-text="conditions[fields.condition]"
                      class="pointer-events-none absolute right-3 top-3 rounded-full border-2 border-ink bg-plate px-2.5 py-0.5 text-xs font-semibold"></span>

                <template x-if="items.length > 1">
                    <div>
                        <button type="button" @pointerdown.stop @click="step(-1)" aria-label="Previous photo" class="{{ $roundButton }} absolute left-2 top-1/2 -translate-y-1/2">
                            <x-icon name="arrow-right" class="size-4 rotate-180" />
                        </button>
                        <button type="button" @pointerdown.stop @click="step(1)" aria-label="Next photo" class="{{ $roundButton }} absolute right-2 top-1/2 -translate-y-1/2">
                            <x-icon name="arrow-right" class="size-4" />
                        </button>
                    </div>
                </template>
                <span x-show="current" class="numerals pointer-events-none absolute bottom-2 right-2 rounded-full border-2 border-ink bg-plate px-2.5 py-0.5 text-xs font-bold">
                    <span x-text="(active + 1) + ' / ' + items.length"></span><span x-show="active === 0"> · Cover</span>
                </span>
            </div>
            <div class="flex flex-col gap-2 p-4" aria-hidden="true">
                <h3 class="min-h-[2lh] font-bold leading-snug line-clamp-2" :class="!fields.title && 'text-ink-soft'" x-text="fields.title || 'Your title'">Your title</h3>
                <p class="numerals flex flex-wrap items-baseline gap-x-1.5">
                    <span class="sign text-2xl" x-text="previewAmount">Tk 0</span>
                    <span x-show="previewUnit" x-text="previewUnit" class="text-sm font-semibold text-ink-soft"></span>
                </p>
                <p x-show="type === 'rent'" x-cloak class="numerals text-sm text-ink-soft">+ <span x-text="previewDeposit"></span> refundable deposit</p>
                <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-1 border-t-2 border-dashed border-tin-deep pt-2 text-sm text-ink-soft">
                    <span x-text="categories[fields.category_id] || 'Category'"></span>
                    <span x-show="fields.pickup_location" class="inline-flex items-center gap-1"><x-icon name="pin" class="size-4" /><span x-text="fields.pickup_location"></span></span>
                    <span class="inline-flex items-center gap-1"><x-icon name="user" class="size-4" /><span x-text="seller"></span></span>
                </div>
            </div>
        </article>

        {{-- Framing controls for the photo on the card --}}
        <template x-if="current">
            <div class="flex flex-col gap-3 rounded-[var(--radius-control)] border-2 border-ink bg-plate p-3">
                <label class="flex items-center gap-3 text-sm font-bold">
                    <span>Zoom</span>
                    <input type="range" min="100" max="300" step="5" x-model.number="current.z" class="h-2 min-w-0 flex-1 cursor-pointer accent-ink"
                           :aria-valuetext="current.z + '%'">
                    <span class="numerals w-11 text-right" x-text="current.z + '%'"></span>
                </label>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" class="btn-paint btn-plate !min-h-9 whitespace-nowrap !px-3 text-sm" @click="move(active, 0)" :disabled="active === 0">Make cover</button>
                    <button type="button" class="btn-paint btn-plate !min-h-9 whitespace-nowrap !px-3 text-sm" @click="centre()">Reset framing</button>
                </div>
            </div>
        </template>
    </aside>

    {{-- Details and price --}}
    <fieldset class="plate order-3 grid min-w-0 gap-x-5 gap-y-5 px-5 py-6 sm:grid-cols-2 sm:px-7 lg:col-start-1">
        <legend class="sr-only">Details</legend>
        <h2 class="text-lg font-bold sm:col-span-2" aria-hidden="true">Details</h2>

        <div class="sm:col-span-2">
            <x-input-label for="title" value="Title" />
            <x-text-input id="title" name="title" :value="$fields['title']" x-model="fields.title" minlength="3" maxlength="120" required
                          placeholder="e.g. Casio fx-991EX calculator" :aria-invalid="$invalid('title')" />
            <x-input-error :messages="$errors->get('title')" />
        </div>

        <div>
            <x-input-label for="category_id" value="Category" />
            <div class="relative">
                <select id="category_id" name="category_id" required x-model="fields.category_id" aria-invalid="{{ $invalid('category_id') }}" class="{{ $field }} appearance-none pr-10">
                    <option value="" disabled @selected($fields['category_id'] === '')>Choose a category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($fields['category_id'] === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <svg class="pointer-events-none absolute right-3 top-1/2 size-5 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
            </div>
            <x-input-error :messages="$errors->get('category_id')" />
        </div>

        <div>
            <x-input-label for="pickup_location">
                Pickup spot <span class="font-semibold text-ink-soft" x-show="type === 'service'" @if ($type !== 'service') x-cloak @endif>(optional)</span>
            </x-input-label>
            <div class="relative">
                <x-icon name="pin" class="pointer-events-none absolute left-3 top-1/2 size-5 -translate-y-1/2 text-ink-soft" />
                <x-text-input id="pickup_location" name="pickup_location" :value="$fields['pickup_location']" x-model="fields.pickup_location" maxlength="120" x-bind:required="type !== 'service'"
                              class="pl-10" placeholder="e.g. Library entrance" :aria-invalid="$invalid('pickup_location')" />
            </div>
            <x-input-error :messages="$errors->get('pickup_location')" />
        </div>

        @foreach ([
            'price' => ["type !== 'rent'", "type === 'rent'"],
            'daily_rate' => ["type === 'rent'", "type !== 'rent'"],
            'deposit_amount' => ["type === 'rent'", "type !== 'rent'"],
        ] as $name => [$shown, $off])
            <div x-show="{{ $shown }}" @if (($name === 'price') === ($type === 'rent')) x-cloak @endif>
                <x-input-label :for="$name">
                    @if ($name === 'price')
                        <span x-text="type === 'service' ? 'Price per session' : 'Price'">{{ $type === 'service' ? 'Price per session' : 'Price' }}</span>
                    @else
                        {{ $name === 'daily_rate' ? 'Daily rate' : 'Refundable deposit' }}
                    @endif
                </x-input-label>
                <div class="relative">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 font-bold text-ink-soft">Tk</span>
                    <x-text-input :id="$name" :name="$name" inputmode="decimal" autocomplete="off" :value="$fields[$name]" class="numerals pl-10 text-lg font-bold"
                                  placeholder="0" required :aria-invalid="$invalid($name)" x-bind:disabled="{{ $off }}"
                                  x-on:input="fields.{{ $name }} = formatMoney($event.target)" />
                </div>
                <x-input-error :messages="$errors->get($name)" />
            </div>
        @endforeach

        <fieldset x-show="type !== 'service'" @if ($type === 'service') x-cloak @endif :class="type === 'rent' && 'sm:col-span-2'">
            <legend class="mb-1.5 block text-sm font-bold">Condition</legend>
            <div class="flex flex-wrap gap-2">
                @foreach ($conditions as $value => $label)
                    <label class="chip cursor-pointer has-[:checked]:bg-ink has-[:checked]:text-marigold has-[:focus-visible]:shadow-[0_0_0_3px_var(--color-cobalt)]">
                        <input type="radio" name="condition" value="{{ $value }}" x-model="fields.condition" class="sr-only" required :disabled="type === 'service'"
                               @checked($fields['condition'] === $value)>
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('condition')" />
        </fieldset>

        <div class="sm:col-span-2">
            <x-input-label for="description" value="Description" />
            <textarea id="description" name="description" rows="4" minlength="10" maxlength="2000" required aria-invalid="{{ $invalid('description') }}"
                      placeholder="What is it, how old, anything a buyer should know?"
                      class="{{ $field }} h-auto py-2.5 leading-relaxed">{{ old('description', $listing?->description) }}</textarea>
            <x-input-error :messages="$errors->get('description')" />
        </div>
    </fieldset>

    <div class="plate order-4 flex flex-col-reverse items-stretch gap-3 bg-tin px-5 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-7 lg:col-start-1">
        <a href="{{ $editing ? route('listings.show', $listing) : route('listings.mine') }}" class="link-paint self-center font-semibold text-cobalt underline sm:mr-auto">Cancel</a>
        <button type="submit" class="btn-paint btn-rani h-12 px-6 text-base" :disabled="preparing || submitting" :aria-busy="submitting.toString()">
            <svg x-show="submitting" x-cloak class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" stroke-dasharray="40 20" /></svg>
            @if ($editing)
                <span x-text="submitting ? 'Saving…' : 'Save changes'">Save changes</span>
            @else
                <span x-text="submitting ? 'Posting…' : 'Post listing'">Post listing</span>
                <x-icon name="arrow-right" x-show="!submitting" />
            @endif
        </button>
    </div>
</form>
