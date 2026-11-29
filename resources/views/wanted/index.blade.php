{{-- F3 Wanted: post what you need; each open request shows the listings that match it right now. --}}
@php
    use App\Enums\WantedRequestStatus;
    use App\Services\CartSummary;

    $field = 'field-input h-12 w-full rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 text-base font-medium text-ink placeholder:text-ink-soft/80 focus:border-ink focus:outline-none focus:ring-0 focus:shadow-[0_0_0_3px_var(--color-cobalt)] aria-[invalid=true]:border-danger aria-[invalid=true]:bg-[#fff6f6]';
@endphp
<x-site-layout title="Wanted">
    <section class="mx-auto max-w-7xl 2xl:max-w-[90rem] px-4 py-10 sm:px-6 md:py-12 lg:px-8" aria-labelledby="wanted-title">
        <div class="mb-6">
            <h1 id="wanted-title" class="sign-paint text-4xl md:text-5xl">Wanted</h1>
            <p class="mt-3 max-w-[60ch] text-ink-soft">Say what you're looking for. When someone lists it, you'll see it here and on the Wanted link.</p>
        </div>

        @can('create', App\Models\WantedRequest::class)
            <form method="POST" action="{{ route('wanted.store') }}" class="plate mb-8 grid gap-4 px-5 py-5 sm:px-6 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_11rem_auto] md:items-end">
                @csrf
                <div>
                    <x-input-label for="keywords" value="Looking for" />
                    <x-text-input id="keywords" name="keywords" :value="old('keywords')" maxlength="200" required placeholder="e.g. Casio fx-991EX calculator"
                                  :aria-invalid="$errors->has('keywords') ? 'true' : 'false'" />
                    <x-input-error :messages="$errors->get('keywords')" />
                </div>
                <div>
                    <x-input-label for="category_id" value="Category" />
                    <div class="relative">
                        <select id="category_id" name="category_id" class="{{ $field }} appearance-none pr-10" aria-invalid="{{ $errors->has('category_id') ? 'true' : 'false' }}">
                            <option value="">Any category</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <svg class="pointer-events-none absolute right-3 top-1/2 size-5 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                    </div>
                    <x-input-error :messages="$errors->get('category_id')" />
                </div>
                <div>
                    <x-input-label for="max_price" value="Up to (optional)" />
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 font-bold text-ink-soft">Tk</span>
                        <x-text-input id="max_price" name="max_price" inputmode="decimal" :value="old('max_price')" placeholder="Any price" class="numerals pl-10"
                                      :aria-invalid="$errors->has('max_price') ? 'true' : 'false'" />
                    </div>
                    <x-input-error :messages="$errors->get('max_price')" />
                </div>
                <button type="submit" class="btn-paint btn-rani h-12 md:mb-0"><x-icon name="plus" />Post request</button>
            </form>
        @endcan

        @if ($requests->isEmpty())
            <div class="plate mx-auto max-w-xl px-6 py-12 text-center">
                <x-icon name="search" class="mx-auto size-10 text-ink-soft" />
                <p class="mt-4 text-xl font-bold">No wanted requests yet.</p>
                <p class="mt-2 text-ink-soft">Post one above. It stays open for {{ config('campustrade.wanted_request_lifetime_days') }} days.</p>
            </div>
        @else
            <ul class="flex flex-col gap-6">
                @foreach ($requests as ['request' => $wanted, 'matches' => $matches])
                    @php $open = $wanted->status === WantedRequestStatus::Open; @endphp
                    <li class="plate overflow-hidden">
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-3 border-b-2 border-dashed border-tin-deep px-5 py-4 sm:px-6">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-lg font-bold">{{ $wanted->keywords }}</p>
                                <p class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-sm text-ink-soft">
                                    <span>{{ $wanted->category?->name ?? 'Any category' }}</span>
                                    <span class="numerals">{{ $wanted->max_price ? 'Up to '.CartSummary::moneyFromDecimal($wanted->max_price) : 'Any price' }}</span>
                                    @if ($open)
                                        <span>Open until <time class="numerals" datetime="{{ $wanted->expires_at->toIso8601String() }}">{{ $wanted->expires_at->format('j M Y') }}</time></span>
                                    @endif
                                </p>
                            </div>
                            <span class="inline-flex items-center rounded-full border-2 border-ink px-3 py-0.5 text-sm font-bold {{ $open ? 'bg-marigold text-ink' : 'hatch-tin text-ink-soft' }}">{{ ucfirst($wanted->status->value) }}</span>
                            @can('close', $wanted)
                                <form method="POST" action="{{ route('wanted.close', $wanted) }}">
                                    @csrf
                                    <button type="submit" class="btn-paint btn-plate !min-h-9 !px-3.5 text-sm">Close</button>
                                </form>
                            @endcan
                        </div>

                        @if ($open)
                            @if ($matches->isEmpty())
                                <p class="px-5 py-5 text-ink-soft sm:px-6">No matching listings yet. They'll show up here as soon as someone posts one.</p>
                            @else
                                <ul class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 sm:gap-5 sm:p-5 lg:grid-cols-4">
                                    @foreach ($matches as $listing)
                                        <li class="flex">
                                            <x-listing-plate :listing="$listing" class="w-full">
                                                @if (in_array($wanted->id.':'.$listing->id, $newMatches, true))
                                                    <x-slot:overlay>
                                                        <span class="absolute bottom-2 left-2 rounded-full border-2 border-ink bg-rani px-2.5 py-0.5 text-xs font-extrabold text-white">New</span>
                                                    </x-slot:overlay>
                                                @endif
                                            </x-listing-plate>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-site-layout>
