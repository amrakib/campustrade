{{-- F15 admin: every coupon, its rule, its uses and whether it works right now. --}}
@php use App\Services\CartSummary; @endphp
<x-site-layout title="Coupons">
    <section id="coupons" class="mx-auto max-w-6xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="coupons-title">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <h1 id="coupons-title" class="sign-paint text-4xl md:text-5xl">Coupons</h1>
            <a href="{{ route('admin.coupons.create') }}" class="btn-paint btn-marigold">New coupon <x-icon name="arrow-right" /></a>
        </div>

        @if (session('status'))
            <p class="mb-4 rounded-[var(--radius-control)] border-2 border-ink bg-marigold/30 px-3 py-2.5 text-sm font-semibold" role="status">{{ session('status') }}</p>
        @endif

        @if ($coupons->isEmpty())
            <div class="plate mx-auto max-w-xl px-6 py-12 text-center">
                <p class="text-xl font-bold">No coupons yet.</p>
                <p class="mt-2 text-ink-soft">Create one and students can type its code at checkout.</p>
            </div>
        @else
            <ul class="flex flex-col gap-4">
                @foreach ($coupons as $coupon)
                    @php $state = $service->state($coupon); @endphp
                    <li class="plate flex flex-wrap items-center gap-x-6 gap-y-3 px-5 py-4">
                        <div class="min-w-0 flex-1">
                            <p class="numerals text-lg font-extrabold">{{ $coupon->code }}
                                <span class="ml-2 rounded-full border-2 border-ink px-2.5 py-0.5 align-middle text-xs font-bold {{ $state === 'Active' ? 'bg-marigold' : 'bg-tin' }}">{{ $state }}</span>
                            </p>
                            <p class="mt-1 font-semibold">{{ $service->describe($coupon) }}</p>
                            <p class="numerals text-sm text-ink-soft">
                                @if ((float) $coupon->min_order_amount > 0)Minimum order {{ CartSummary::moneyFromDecimal($coupon->min_order_amount) }} · @endif
                                {{ $coupon->starts_at->format('j M Y') }} to {{ $coupon->ends_at->format('j M Y') }}
                            </p>
                        </div>
                        <p class="numerals text-sm font-semibold">Used {{ $coupon->used_count }}{{ $coupon->usage_limit !== null ? ' of '.$coupon->usage_limit : '' }}</p>
                        <div class="flex gap-2">
                            <a href="{{ route('admin.coupons.edit', $coupon) }}" class="btn-paint btn-plate !min-h-10 !py-2">Edit<span class="sr-only"> {{ $coupon->code }}</span></a>
                            <form method="POST" action="{{ route('admin.coupons.toggle', $coupon) }}">
                                @csrf
                                <button type="submit" class="btn-paint btn-plate !min-h-10 !py-2">{{ $coupon->is_active ? 'Switch off' : 'Switch on' }}<span class="sr-only"> {{ $coupon->code }}</span></button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="mt-6">{{ $coupons->links() }}</div>
        @endif
    </section>
</x-site-layout>
