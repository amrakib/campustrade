{{-- F20: balance, payout request form, ledger and payout history. --}}
@php
    $field = 'block w-full rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 py-2.5 text-ink focus:border-ink focus:outline-none focus:ring-0 focus:shadow-[0_0_0_3px_var(--color-cobalt)] aria-[invalid=true]:border-danger';
    $methodNames = ['bkash' => 'bKash', 'nagad' => 'Nagad', 'bank' => 'Bank account'];
    $statusStyle = ['pending' => 'bg-marigold text-ink', 'approved' => 'bg-field text-white', 'rejected' => 'bg-danger text-white'];
@endphp
<x-site-layout title="Wallet">
    <section class="mx-auto max-w-4xl px-4 py-10 sm:px-6 md:py-14 lg:px-8" aria-labelledby="wallet-title">
        <h1 id="wallet-title" class="sign-paint text-4xl md:text-5xl">Wallet</h1>

        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            <div class="plate px-5 py-4"><p class="text-sm font-semibold text-ink-soft">Balance</p><p class="numerals mt-1 text-3xl font-extrabold">{{ $balance }}</p></div>
            <div class="plate px-5 py-4"><p class="text-sm font-semibold text-ink-soft">Available to withdraw</p><p class="numerals mt-1 text-3xl font-extrabold">{{ $available }}</p></div>
            <div class="plate px-5 py-4"><p class="text-sm font-semibold text-ink-soft">Waiting for approval</p><p class="numerals mt-1 text-3xl font-extrabold">{{ $pending ?? 'Tk 0' }}</p></div>
        </div>
        <p class="mt-3 text-sm text-ink-soft">When a buyer confirms they received an item, you earn the price minus the {{ rtrim(rtrim(number_format(config('campustrade.commission_rate') * 100, 2), '0'), '.') }}% platform commission.</p>

        <div class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="flex flex-col gap-6">
                <div class="plate overflow-hidden">
                    <h2 class="border-b-2 border-ink bg-tin px-5 py-3 text-lg font-bold">History</h2>
                    @if (! $transactions || $transactions->isEmpty())
                        <p class="px-5 py-8 text-center text-ink-soft">Nothing yet. Money from your sales shows up here.</p>
                    @else
                        <ul class="divide-y-2 divide-dashed divide-tin-deep">
                            @foreach ($transactions as $entry)
                                @php $in = (float) $entry->amount > 0; @endphp
                                <li class="flex items-center justify-between gap-4 px-5 py-3">
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold">{{ $entry->description ?? $entry->type->label() }}</p>
                                        <p class="text-sm text-ink-soft"><time datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->format('j M Y, g:i a') }}</time> · balance {{ \App\Services\CartSummary::moneyFromDecimal($entry->balance_after) }}</p>
                                    </div>
                                    <p class="numerals shrink-0 text-lg font-extrabold {{ $in ? 'text-field' : 'text-danger' }}">{{ $in ? '+' : '−' }}{{ \App\Services\CartSummary::moneyFromDecimal(abs((float) $entry->amount)) }}</p>
                                </li>
                            @endforeach
                        </ul>
                        <div class="px-5 py-3">{{ $transactions->links() }}</div>
                    @endif
                </div>

                @if ($payouts->isNotEmpty())
                    <div class="plate overflow-hidden">
                        <h2 class="border-b-2 border-ink bg-tin px-5 py-3 text-lg font-bold">Payout requests</h2>
                        <ul class="divide-y-2 divide-dashed divide-tin-deep">
                            @foreach ($payouts as $payout)
                                <li class="px-5 py-3">
                                    <p class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="numerals font-extrabold">{{ \App\Services\CartSummary::moneyFromDecimal($payout->amount) }}</span>
                                        <span class="inline-flex items-center rounded-full border-2 border-ink px-2.5 py-0.5 text-xs font-bold {{ $statusStyle[$payout->status->value] }}">{{ $payout->status->label() }}</span>
                                    </p>
                                    <p class="text-sm text-ink-soft">{{ $methodNames[$payout->method->value] }} {{ $payout->account_number }} · {{ $payout->created_at->format('j M Y') }}</p>
                                    @if ($payout->note)<p class="mt-1 text-sm">Note: {{ $payout->note }}</p>@endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <aside class="plate h-fit px-5 py-5" aria-labelledby="payout-title">
                <h2 id="payout-title" class="text-lg font-bold">Withdraw</h2>
                @if (! $canWithdraw)
                    <p class="mt-2 text-sm text-ink-soft">There is nothing to withdraw right now. Once you have earnings and no request is waiting for approval, you can ask for a payout here.</p>
                    @error('amount')<x-input-error :messages="[$message]" />@enderror
                @else
                    <p class="mt-1 text-sm text-ink-soft">An admin approves each request. The money leaves your wallet when it is approved.</p>
                    <form method="POST" action="{{ route('wallet.payouts.store') }}" class="mt-4 flex flex-col gap-4" x-data="{ method: '{{ old('method', 'bkash') }}' }">
                        @csrf
                        <div>
                            <label for="amount" class="mb-1 block text-sm font-semibold">Amount (Tk)</label>
                            <input id="amount" name="amount" inputmode="decimal" required value="{{ old('amount') }}" placeholder="500"
                                   aria-invalid="{{ $errors->has('amount') ? 'true' : 'false' }}" class="numerals {{ $field }}">
                            <x-input-error :messages="$errors->get('amount')" />
                        </div>
                        <div>
                            <label for="method" class="mb-1 block text-sm font-semibold">Send to</label>
                            <select id="method" name="method" x-model="method" class="{{ $field }}">
                                @foreach ($methods as $method)
                                    <option value="{{ $method->value }}">{{ $methodNames[$method->value] }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('method')" />
                        </div>
                        <div>
                            <label for="account_number" class="mb-1 block text-sm font-semibold" x-text="method === 'bank' ? 'Bank account number' : 'Mobile number'">Mobile number</label>
                            <input id="account_number" name="account_number" required maxlength="40" value="{{ old('account_number') }}"
                                   aria-invalid="{{ $errors->has('account_number') ? 'true' : 'false' }}" class="numerals {{ $field }}">
                            <x-input-error :messages="$errors->get('account_number')" />
                        </div>
                        <button type="submit" class="btn-paint btn-marigold w-full">Request payout</button>
                    </form>
                @endif
            </aside>
        </div>
    </section>
</x-site-layout>
