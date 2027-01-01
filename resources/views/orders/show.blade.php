{{-- F8 one order: items, total, the actions this viewer may take, and every status change with its time. --}}
<x-site-layout :title="$order->number">
    <section id="order" data-live="order:{{ $order->number }}" class="mx-auto max-w-5xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="order-title">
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
                    {{-- F15: only the buyer's payment is smaller; the seller is paid from the full price --}}
                    @if ($discount && $order->buyer_id === auth()->id())
                        <p class="numerals flex justify-between gap-3 bg-tin px-5 pb-3 text-sm text-ink-soft"><span>Coupon −{{ $discount }}</span><span>You paid <strong class="text-ink">{{ $paid }}</strong></span></p>
                    @endif
                </div>

                {{-- F10: where and when to meet. Shown once the seller confirms; either side proposes, the other agrees. --}}
                @php $meetup = $order->meetup; @endphp
                @if ($meetup || Gate::allows('arrangeMeetup', $order))
                    <div class="plate px-5 py-5" id="meetup" x-data="{ editing: {{ $errors->hasAny(['location', 'scheduled_at']) ? 'true' : 'false' }} }">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-lg font-bold">Meetup</h2>
                            @if ($meetup)
                                <span class="inline-flex items-center rounded-full border-2 border-ink px-2.5 py-0.5 text-xs font-bold {{ $meetup->status === \App\Enums\MeetupStatus::Agreed ? 'bg-field text-white' : 'bg-marigold text-ink' }}">
                                    {{ $meetup->status === \App\Enums\MeetupStatus::Agreed ? 'Agreed' : 'Waiting for an answer' }}
                                </span>
                            @endif
                        </div>

                        @if ($meetup)
                            <dl class="mt-3 grid grid-cols-[auto_minmax(0,1fr)] gap-x-4 gap-y-1.5 text-sm">
                                <dt class="font-semibold text-ink-soft">Where</dt>
                                <dd class="inline-flex items-center gap-1"><x-icon name="pin" class="size-4 shrink-0" />{{ $meetup->location }}</dd>
                                <dt class="font-semibold text-ink-soft">When</dt>
                                <dd class="numerals"><time datetime="{{ $meetup->scheduled_at->toIso8601String() }}">{{ $meetup->scheduled_at->format('D j M, g:i a') }}</time></dd>
                            </dl>
                            <p class="mt-2 text-xs text-ink-soft">
                                Proposed by {{ $meetup->proposed_by === auth()->id() ? 'you' : Str::of(($meetup->proposed_by === $order->buyer_id ? $order->buyer : $order->seller)->name)->before(' ') }}.
                            </p>
                        @else
                            <p class="mt-2 text-sm text-ink-soft">Suggest a public place on campus and a time that suits you; the other person agrees or suggests another.</p>
                        @endif

                        <div class="mt-4 flex flex-wrap items-center gap-3" x-show="!editing">
                            @can('agreeMeetup', $order)
                                <form method="POST" action="{{ route('orders.meetup.agree', $order) }}">@csrf<button type="submit" class="btn-paint btn-marigold !min-h-10 !py-2 text-sm">Agree to this</button></form>
                            @endcan
                            @can('arrangeMeetup', $order)
                                <button type="button" @click="editing = true" class="{{ $meetup ? 'link-paint text-sm font-semibold text-cobalt underline' : 'btn-paint btn-plate !min-h-10 !py-2 text-sm' }}">
                                    {{ $meetup ? 'Suggest another time or place' : 'Suggest a meetup' }}
                                </button>
                            @endcan
                        </div>

                        @can('arrangeMeetup', $order)
                            <form method="POST" action="{{ route('orders.meetup.propose', $order) }}" class="mt-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_14rem_auto] sm:items-start" x-show="editing" x-cloak>
                                @csrf
                                @method('PUT')
                                <div>
                                    <label for="meetup-location" class="mb-1 block text-sm font-semibold">Where</label>
                                    <input id="meetup-location" name="location" maxlength="150" required value="{{ old('location', $meetup?->location) }}" placeholder="Library entrance"
                                           aria-invalid="{{ $errors->has('location') ? 'true' : 'false' }}" @error('location') aria-describedby="meetup-location-error" @enderror
                                           class="h-11 w-full rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 focus:border-ink focus:shadow-[0_0_0_3px_var(--color-cobalt)] focus:outline-none focus:ring-0 aria-[invalid=true]:border-danger">
                                    <x-input-error id="meetup-location-error" :messages="$errors->get('location')" />
                                </div>
                                <div>
                                    <label for="meetup-time" class="mb-1 block text-sm font-semibold">When</label>
                                    <input id="meetup-time" type="datetime-local" name="scheduled_at" required
                                           min="{{ now()->format('Y-m-d\TH:i') }}" max="{{ now()->addDays(\App\Http\Requests\ProposeMeetupRequest::MAX_DAYS_AHEAD)->format('Y-m-d\TH:i') }}"
                                           value="{{ old('scheduled_at', $meetup?->scheduled_at?->format('Y-m-d\TH:i')) }}"
                                           aria-invalid="{{ $errors->has('scheduled_at') ? 'true' : 'false' }}" @error('scheduled_at') aria-describedby="meetup-time-error" @enderror
                                           class="numerals h-11 w-full rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 focus:border-ink focus:shadow-[0_0_0_3px_var(--color-cobalt)] focus:outline-none focus:ring-0 aria-[invalid=true]:border-danger">
                                    <x-input-error id="meetup-time-error" :messages="$errors->get('scheduled_at')" />
                                </div>
                                <div class="flex items-center gap-3 sm:pt-6">
                                    <button type="submit" class="btn-paint btn-marigold !min-h-11">Propose</button>
                                    <button type="button" @click="editing = false" class="link-paint text-sm font-semibold text-cobalt underline">Cancel</button>
                                </div>
                            </form>
                        @endcan
                    </div>
                @endif

                {{-- F18: the buyer rates the seller once the order is complete; both sides see the review --}}
                @include('reviews.panel', ['reviewable' => $order, 'reviewerId' => $order->buyer_id, 'reviewed' => $order->seller, 'action' => route('orders.review', $order), 'noun' => 'order'])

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

                @if ($refunded)
                    <p class="mt-4 rounded-[var(--radius-control)] border-2 border-ink bg-marigold/30 px-3 py-2 text-sm font-semibold">{{ $refunded }} went back to {{ $order->buyer_id === auth()->id() ? 'your' : "the buyer's" }} wallet.</p>
                @endif

                @php $confirmed = $order->status === \App\Enums\OrderStatus::Confirmed; @endphp
                {{-- F10: the buyer's one-time code. The seller types it in once the item changes hands. --}}
                @if ($confirmed && $order->buyer_id === auth()->id() && $order->handover_code)
                    <div class="mt-4 rounded-[var(--radius-control)] border-2 border-ink bg-tin px-3.5 py-3">
                        <p class="text-sm font-semibold">Your handover code</p>
                        <p class="plate numerals mt-2 inline-block rotate-1 px-3 py-1.5 text-2xl font-extrabold tracking-[0.12em]">{{ substr($order->handover_code, 0, 3) }} {{ substr($order->handover_code, 3) }}</p>
                        <p class="mt-2 text-xs text-ink-soft">Give it to the seller only once the item is in your hands. It confirms the handover.</p>
                    </div>
                @endif
                @if ($confirmed && $order->seller_id === auth()->id() && $order->isHandoverLocked())
                    <p class="mt-4 rounded-[var(--radius-control)] border-2 border-danger bg-[#fff6f6] px-3 py-2 text-sm font-semibold text-danger" role="alert">Handover is locked after too many wrong codes. Cancel the order to refund the buyer.</p>
                @endif

                <div class="mt-5 flex flex-col gap-2">
                    @can('confirm', $order)
                        <form method="POST" action="{{ route('orders.confirm', $order) }}">
                            @csrf
                            <button type="submit" class="btn-paint btn-marigold w-full">Confirm order</button>
                        </form>
                    @endcan
                    @can('handOver', $order)
                        {{-- F10: the seller enters the buyer's code to hand over; wrong codes count towards a lock. --}}
                        <form method="POST" action="{{ route('orders.hand-over', $order) }}" class="flex flex-col gap-2">
                            @csrf
                            <label for="code" class="text-sm font-semibold">Buyer's handover code</label>
                            <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required placeholder="000 000"
                                   aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}" @error('code') aria-describedby="code-error" @enderror
                                   class="numerals h-12 rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 text-center text-xl font-extrabold tracking-[0.2em] focus:border-ink focus:shadow-[0_0_0_3px_var(--color-cobalt)] focus:outline-none focus:ring-0 aria-[invalid=true]:border-danger aria-[invalid=true]:bg-[#fff6f6]">
                            <x-input-error id="code-error" :messages="$errors->get('code')" class="!mt-0" />
                            <p class="text-xs text-ink-soft">Ask for it when you hand the item over. {{ config('campustrade.handover_max_attempts') }} wrong codes lock the handover.</p>
                            <button type="submit" class="btn-paint btn-marigold w-full">Confirm handover</button>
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
                                <p class="text-xs text-ink-soft">The items go back on sale and the buyer's money goes to their wallet.</p>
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
