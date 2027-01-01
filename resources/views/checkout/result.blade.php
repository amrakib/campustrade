{{-- F7 result page. Four states: order placed, paid but sold out (refund), still confirming, didn't go through. --}}
@php
    use App\Enums\PaymentStatus;
    use App\Services\CartSummary;
@endphp
<x-site-layout title="Your payment">
    <section class="mx-auto max-w-3xl px-4 py-10 sm:px-6 md:py-14" aria-labelledby="result-title">
        @if ($payment->status === PaymentStatus::Paid && $placed->isNotEmpty())
            <h1 id="result-title" class="sign-paint text-4xl md:text-5xl">Order placed</h1>
            <p class="mt-4 text-ink-soft">Thank you. Each seller below will arrange a meetup with you.</p>
            <ul class="mt-8 flex flex-col gap-6" aria-label="Your orders">
                @foreach ($placed as $order)
                    <li class="plate overflow-hidden">
                        <div class="ornament-band h-3 border-t-0" aria-hidden="true"></div>
                        <div class="flex flex-wrap items-baseline justify-between gap-2 border-b-2 border-dashed border-tin-deep px-5 py-4">
                            <h2 class="numerals text-lg font-bold"><a href="{{ route('orders.show', $order) }}" class="link-paint underline">{{ $order->number }}</a></h2>
                            <p class="text-sm text-ink-soft">From {{ $order->seller->name }}</p>
                        </div>
                        <ul class="divide-y-2 divide-dashed divide-tin-deep">
                            @foreach ($order->items as $item)
                                <li class="flex items-baseline justify-between gap-4 px-5 py-3">
                                    <span class="min-w-0 break-words font-semibold">{{ $item->title }}</span>
                                    <span class="numerals shrink-0 font-extrabold">{{ CartSummary::moneyFromDecimal($item->price) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('home') }}#fresh" class="btn-paint btn-rani mt-8">Keep browsing <x-icon name="arrow-right" /></a>
        @elseif ($payment->status === PaymentStatus::Paid)
            <h1 id="result-title" class="sign-paint text-4xl md:text-5xl">Sold before you paid</h1>
            <div class="plate mt-8 flex flex-col gap-3 px-6 py-8" role="status">
                <p class="text-lg font-bold">Your payment of {{ CartSummary::moneyFromDecimal($payment->amount) }} arrived after the items were sold, so no order was placed. The full amount is in your <a href="{{ route('wallet.show') }}" class="link-paint text-cobalt underline">wallet</a>.</p>
                @foreach ($cancelled->pluck('cancellation_reason')->filter()->unique() as $reason)
                    <p class="text-ink-soft">{{ $reason }}</p>
                @endforeach
                <a href="{{ route('cart.index') }}" class="btn-paint btn-plate mt-2 self-start">Back to your cart</a>
            </div>
        @elseif ($payment->status === PaymentStatus::Initiated)
            <h1 id="result-title" class="sign-paint text-4xl md:text-5xl">One moment</h1>
            <div class="plate mt-8 flex flex-col gap-3 px-6 py-8" role="status">
                <p class="text-lg font-bold">We're still confirming your payment.</p>
                <p class="text-ink-soft">This usually takes a few seconds. Reload in a moment to see the result.</p>
                <a href="{{ route('checkout.result', $payment->tran_id) }}" class="btn-paint btn-marigold mt-2 self-start">Reload</a>
            </div>
        @else
            <h1 id="result-title" class="sign-paint text-4xl md:text-5xl">Not paid</h1>
            <div class="plate mt-8 flex flex-col gap-3 px-6 py-8" role="status">
                <p class="text-lg font-bold">Your payment didn't go through. The items are back on the board.</p>
                <p class="text-ink-soft">You can try again from your cart.</p>
                <a href="{{ route('cart.index') }}" class="btn-paint btn-marigold mt-2 self-start">Back to your cart</a>
            </div>
        @endif
    </section>
</x-site-layout>
