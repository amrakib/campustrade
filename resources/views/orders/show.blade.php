{{-- F8 one order: items, total, the actions this viewer may take, and every status change with its time. --}}
<x-site-layout :title="$order->number">
    <section class="mx-auto max-w-5xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="order-title">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 id="order-title" class="sign-paint numerals text-4xl md:text-5xl">{{ $order->number }}</h1>
                <p class="mt-3 text-ink-soft">
                    {{ $order->buyer_id === auth()->id() ? 'Bought from '.$order->seller->name : 'Sold to '.$order->buyer->name }}
                    · {{ $order->created_at->format('j M Y') }}
                </p>
            </div>
            <a href="{{ route('orders.index', $order->seller_id === auth()->id() ? ['tab' => 'selling'] : []) }}" class="link-paint font-semibold text-cobalt underline">All orders</a>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="flex flex-col gap-6">
                <div class="plate overflow-hidden">
                    <div class="ornament-band h-3 border-t-0" aria-hidden="true"></div>
                    <ul class="divide-y-2 divide-dashed divide-tin-deep">
                        @foreach ($order->items as $item)
                            @php $cover = $item->listing->images->first(); @endphp
                            <li class="flex items-center gap-4 px-5 py-4">
                                <div class="size-16 shrink-0 overflow-hidden rounded-[var(--radius-control)] border-2 border-ink skeleton-tin" aria-hidden="true">
                                    @if ($cover)
                                        <img src="{{ $cover->url() }}" alt="" class="size-full object-cover" style="{{ $cover->cropStyle() }}" loading="lazy">
                                    @endif
                                </div>
                                {{-- The title and price are as bought; the link opens the post as it is now. --}}
                                <a href="{{ route('listings.show', $item->listing) }}" class="min-w-0 flex-1 font-semibold transition-colors duration-300 hover:text-[#8a6200]">{{ $item->title }}</a>
                                <span class="numerals font-bold">{{ \App\Services\CartSummary::moneyFromDecimal($item->price) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="flex items-baseline justify-between border-t-2 border-ink bg-tin px-5 py-3">
                        <span class="font-bold">Total</span>
                        <span class="numerals text-xl font-extrabold">{{ $total }}</span>
                    </div>
                </div>

                <div class="plate px-5 py-5">
                    <h2 class="text-lg font-bold">History</h2>
                    <ol class="mt-4 flex flex-col gap-4 border-l-2 border-ink pl-5">
                        @foreach ($order->statusHistories as $history)
                            @php
                                $who = $history->changedBy;
                                $role = $who?->id === $order->buyer_id ? 'buyer' : ($who?->id === $order->seller_id ? 'seller' : null);
                            @endphp
                            <li class="relative">
                                <span class="absolute -left-[1.85rem] top-1.5 size-3 rounded-full border-2 border-ink bg-marigold" aria-hidden="true"></span>
                                <p class="font-bold">{{ $history->to_status->label() }}</p>
                                <p class="text-sm text-ink-soft">
                                    {{ $who?->name ?? 'CampusTrade' }}@if ($role) ({{ $role }})@endif ·
                                    <time datetime="{{ $history->created_at->toIso8601String() }}">{{ $history->created_at->format('j M Y, g:i a') }}</time>
                                </p>
                                @if ($history->note)
                                    <p class="mt-1 text-sm">{{ $history->note }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>

            <aside class="plate order-first h-fit px-5 py-5 lg:order-none" aria-labelledby="status-title">
                <h2 id="status-title" class="text-sm font-semibold text-ink-soft">Status</h2>
                <x-order-status :status="$order->status" class="mt-2 text-base" />

                @if ($refundDue)
                    <p class="mt-4 rounded-[var(--radius-control)] border-2 border-ink bg-marigold/30 px-3 py-2 text-sm font-semibold">Refund due: {{ $refundDue }}</p>
                @endif

                <div class="mt-5 flex flex-col gap-2">
                    @can('confirm', $order)
                        <form method="POST" action="{{ route('orders.confirm', $order) }}">
                            @csrf
                            <button type="submit" class="btn-paint btn-marigold w-full">Confirm order</button>
                        </form>
                    @endcan
                    @can('handOver', $order)
                        <form method="POST" action="{{ route('orders.hand-over', $order) }}">
                            @csrf
                            <button type="submit" class="btn-paint btn-marigold w-full">Mark handed over</button>
                        </form>
                    @endcan
                    @can('complete', $order)
                        <form method="POST" action="{{ route('orders.complete', $order) }}">
                            @csrf
                            <button type="submit" class="btn-paint btn-marigold w-full">I received it</button>
                        </form>
                    @endcan
                    @can('cancel', $order)
                        <div x-data="{ open: {{ $errors->has('reason') ? 'true' : 'false' }} }">
                            <button type="button" class="btn-paint btn-plate btn-sweep-danger w-full" x-show="!open" @click="open = true">Cancel order</button>
                            <form method="POST" action="{{ route('orders.cancel', $order) }}" x-show="open" x-cloak class="flex flex-col gap-2">
                                @csrf
                                <label for="reason" class="text-sm font-semibold">Reason (optional)</label>
                                <textarea id="reason" name="reason" rows="2" maxlength="200" class="rounded-[var(--radius-control)] border-2 border-ink">{{ old('reason') }}</textarea>
                                @error('reason')
                                    <p class="text-sm font-semibold text-danger" role="alert">{{ $message }}</p>
                                @enderror
                                <p class="text-xs text-ink-soft">The items go back on sale and a refund becomes due.</p>
                                <button type="submit" class="btn-paint w-full bg-danger text-white">Yes, cancel the order</button>
                                <button type="button" class="link-paint self-center text-sm font-semibold text-cobalt underline" @click="open = false">Keep the order</button>
                            </form>
                        </div>
                    @endcan
                </div>
            </aside>
        </div>
    </section>
</x-site-layout>
