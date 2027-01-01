{{-- F20: payout requests. Approving takes the money out of the seller's wallet. --}}
@php $style = ['pending' => 'bg-marigold text-ink', 'approved' => 'bg-field text-white', 'rejected' => 'bg-danger text-white']; @endphp
<x-site-layout title="Payouts">
    <section class="mx-auto max-w-4xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="payouts-title">
        <h1 id="payouts-title" class="sign-paint mb-6 text-4xl md:text-5xl">Moderation</h1>
        @include('admin.partials.nav', ['current' => 'payouts'])
        @error('payout')<x-input-error :messages="[$message]" class="mb-3" />@enderror

        <nav class="mb-4 flex gap-2" aria-label="Payout lists">
            <a href="{{ route('admin.payouts.index') }}" class="chip" @if ($filter === 'pending') aria-current="true" @endif>Waiting</a>
            <a href="{{ route('admin.payouts.index', ['filter' => 'all']) }}" class="chip" @if ($filter === 'all') aria-current="true" @endif>All</a>
        </nav>

        @if ($payouts->isEmpty())
            <div class="plate px-6 py-12 text-center"><p class="text-xl font-bold">{{ $filter === 'pending' ? 'No payouts waiting.' : 'No payouts yet.' }}</p></div>
        @else
            <ul class="flex flex-col gap-3">
                @foreach ($payouts as $payout)
                    <li class="plate px-5 py-4" x-data="{ rejecting: false }">
                        <p class="flex flex-wrap items-center justify-between gap-2">
                            <span><span class="numerals text-xl font-extrabold">{{ \App\Services\CartSummary::moneyFromDecimal($payout->amount) }}</span> <span class="text-ink-soft">to {{ Str::of($payout->wallet->user->name)->before(' ') }}</span></span>
                            <span class="inline-flex items-center rounded-full border-2 border-ink px-2.5 py-0.5 text-xs font-bold {{ $style[$payout->status->value] }}">{{ $payout->status->label() }}</span>
                        </p>
                        <p class="mt-1 text-sm text-ink-soft">{{ $payout->method->label() }} · <span class="numerals">{{ $payout->account_number }}</span> · requested {{ $payout->created_at->diffForHumans() }}</p>
                        @if ($payout->status !== \App\Enums\PayoutStatus::Pending)
                            <p class="mt-1 text-sm">{{ $payout->status->label() }} by {{ $payout->reviewer?->name ?? 'an admin' }}@if ($payout->note): {{ $payout->note }}@endif</p>
                        @else
                            <div class="mt-3 flex flex-wrap items-start gap-3" x-show="!rejecting">
                                <form method="POST" action="{{ route('admin.payouts.approve', $payout) }}">@csrf<button type="submit" class="btn-paint btn-marigold !min-h-10 !py-2 text-sm">Approve</button></form>
                                <button type="button" class="btn-paint btn-plate !min-h-10 !py-2 text-sm" @click="rejecting = true">Reject</button>
                            </div>
                            <form method="POST" action="{{ route('admin.payouts.reject', $payout) }}" class="mt-3 flex flex-col gap-2" x-show="rejecting" x-cloak>
                                @csrf
                                <label for="reject-{{ $payout->id }}" class="text-sm font-semibold">Why? (the seller sees this)</label>
                                <textarea id="reject-{{ $payout->id }}" name="note" rows="2" maxlength="300" required class="rounded-[var(--radius-control)] border-2 border-ink"></textarea>
                                <div class="flex items-center gap-3">
                                    <button type="submit" class="btn-paint bg-danger text-white !min-h-10 !py-2 text-sm">Reject payout</button>
                                    <button type="button" class="link-paint text-sm font-semibold text-cobalt underline" @click="rejecting = false">Back</button>
                                </div>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="mt-6">{{ $payouts->links() }}</div>
        @endif
    </section>
</x-site-layout>
