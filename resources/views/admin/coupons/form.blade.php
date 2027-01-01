{{-- F15 admin: create or edit one coupon. --}}
@php
    $editing = $coupon->exists;
    $field = 'h-11 w-full rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 focus:border-ink focus:shadow-[0_0_0_3px_var(--color-cobalt)] focus:outline-none focus:ring-0 aria-[invalid=true]:border-danger';
    $dateValue = fn (string $name) => old($name, $coupon->{$name}?->format('Y-m-d\TH:i'));
    $type = old('discount_type', $coupon->discount_type?->value ?? 'percent');
@endphp
<x-site-layout :title="$editing ? 'Edit coupon' : 'New coupon'">
    <section id="coupon-form" class="mx-auto max-w-2xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="coupon-form-title">
        <a href="{{ route('admin.coupons.index') }}" class="link-paint mb-6 inline-flex items-center gap-1.5 font-semibold text-cobalt underline">
            <x-icon name="arrow-right" class="size-4 rotate-180" />All coupons
        </a>
        <h1 id="coupon-form-title" class="sign-paint text-4xl md:text-5xl">{{ $editing ? 'Edit '.$coupon->code : 'New coupon' }}</h1>

        <form method="POST" action="{{ $editing ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}"
              class="plate mt-8 flex flex-col gap-5 px-5 py-6" x-data="{ type: @js($type) }">
            @csrf
            @if ($editing) @method('PUT') @endif

            <div>
                <label for="code" class="mb-1 block text-sm font-semibold">Code</label>
                <input id="code" name="code" value="{{ old('code', $coupon->code) }}" required maxlength="30" autocomplete="off"
                       @readonly($editing && $coupon->used_count > 0) aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}"
                       class="numerals {{ $field }} uppercase">
                <p class="mt-1 text-xs text-ink-soft">Letters, numbers, - and _. Students can type it in any case.@if ($editing && $coupon->used_count > 0) The code is locked because the coupon has been used.@endif</p>
                <x-input-error :messages="$errors->get('code')" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="discount_type" class="mb-1 block text-sm font-semibold">Kind of discount</label>
                    <select id="discount_type" name="discount_type" x-model="type" class="{{ $field }}">
                        @foreach ($types as $kind)
                            <option value="{{ $kind->value }}" @selected($type === $kind->value)>{{ $kind->value === 'percent' ? 'Percentage off' : 'Fixed amount off' }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('discount_type')" />
                </div>
                <div>
                    <label for="discount_value" class="mb-1 block text-sm font-semibold"><span x-text="type === 'percent' ? 'Percent off' : 'Taka off'">Percent off</span></label>
                    <input id="discount_value" name="discount_value" type="number" step="0.01" min="1" required value="{{ old('discount_value', $coupon->discount_value) }}"
                           aria-invalid="{{ $errors->has('discount_value') ? 'true' : 'false' }}" class="numerals {{ $field }}">
                    <x-input-error :messages="$errors->get('discount_value')" />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div x-show="type === 'percent'">
                    <label for="max_discount" class="mb-1 block text-sm font-semibold">Most it can take off (Tk, optional)</label>
                    <input id="max_discount" name="max_discount" type="number" step="0.01" min="1" value="{{ old('max_discount', $coupon->max_discount) }}"
                           aria-invalid="{{ $errors->has('max_discount') ? 'true' : 'false' }}" class="numerals {{ $field }}">
                    <x-input-error :messages="$errors->get('max_discount')" />
                </div>
                <div>
                    <label for="min_order_amount" class="mb-1 block text-sm font-semibold">Minimum order (Tk)</label>
                    <input id="min_order_amount" name="min_order_amount" type="number" step="0.01" min="0" value="{{ old('min_order_amount', $coupon->min_order_amount) }}"
                           aria-invalid="{{ $errors->has('min_order_amount') ? 'true' : 'false' }}" class="numerals {{ $field }}">
                    <x-input-error :messages="$errors->get('min_order_amount')" />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="starts_at" class="mb-1 block text-sm font-semibold">Valid from</label>
                    <input id="starts_at" name="starts_at" type="datetime-local" required value="{{ $dateValue('starts_at') }}"
                           aria-invalid="{{ $errors->has('starts_at') ? 'true' : 'false' }}" class="numerals {{ $field }}">
                    <x-input-error :messages="$errors->get('starts_at')" />
                </div>
                <div>
                    <label for="ends_at" class="mb-1 block text-sm font-semibold">Valid until</label>
                    <input id="ends_at" name="ends_at" type="datetime-local" required value="{{ $dateValue('ends_at') }}"
                           aria-invalid="{{ $errors->has('ends_at') ? 'true' : 'false' }}" class="numerals {{ $field }}">
                    <x-input-error :messages="$errors->get('ends_at')" />
                </div>
            </div>

            <div>
                <label for="usage_limit" class="mb-1 block text-sm font-semibold">Total uses allowed (empty = unlimited)</label>
                <input id="usage_limit" name="usage_limit" type="number" min="1" value="{{ old('usage_limit', $coupon->usage_limit) }}"
                       aria-invalid="{{ $errors->has('usage_limit') ? 'true' : 'false' }}" class="numerals {{ $field }}">
                @if ($editing)<p class="mt-1 text-xs text-ink-soft">Used so far: {{ $coupon->used_count }}.</p>@endif
                <x-input-error :messages="$errors->get('usage_limit')" />
            </div>

            <label class="inline-flex items-center gap-2 font-semibold">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->is_active))>
                Active (students can use it)
            </label>

            <button type="submit" class="btn-paint btn-marigold w-full">{{ $editing ? 'Save changes' : 'Create coupon' }}</button>
        </form>
    </section>
</x-site-layout>
