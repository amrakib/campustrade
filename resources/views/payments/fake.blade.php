{{-- F7 fake gateway page (development only): choose how the payment ends. These forms post to stateless callbacks, so no @csrf. --}}
@php
    use App\Enums\PaymentStatus;
    use App\Services\CartSummary;
@endphp
<x-site-layout title="Test payment">
    <section class="mx-auto max-w-xl px-4 py-10 sm:px-6 md:py-14" aria-labelledby="fake-title">
        <p class="rounded-[var(--radius-control)] border-2 border-ink bg-marigold/30 px-3 py-2 text-sm font-bold" role="note">Test payment page. No real money moves.</p>
        <h1 id="fake-title" class="sign-paint m-paint mt-6 text-5xl md:text-6xl">Pay</h1>

        <div class="plate mt-8 flex flex-col gap-5 p-6">
            <div>
                <p class="text-sm font-semibold text-ink-soft">Amount</p>
                <p class="numerals sign text-5xl">{{ CartSummary::moneyFromDecimal($payment->amount) }}</p>
            </div>
            @if ($payment->status !== PaymentStatus::Initiated)
                <p class="font-bold text-danger" role="alert">This payment is already closed.</p>
            @endif
            <div class="grid gap-3 sm:grid-cols-3">
                <form method="POST" action="{{ route('payments.success') }}" x-data="{ busy: false }" @submit="busy = true">
                    <input type="hidden" name="tran_id" value="{{ $payment->tran_id }}">
                    <input type="hidden" name="val_id" value="FAKE-{{ $payment->tran_id }}">
                    <button type="submit" class="btn-paint btn-marigold w-full" :disabled="busy">Pay</button>
                </form>
                <form method="POST" action="{{ route('payments.fail') }}">
                    <input type="hidden" name="tran_id" value="{{ $payment->tran_id }}">
                    <button type="submit" class="btn-paint btn-plate w-full">Fail</button>
                </form>
                <form method="POST" action="{{ route('payments.cancel') }}">
                    <input type="hidden" name="tran_id" value="{{ $payment->tran_id }}">
                    <button type="submit" class="btn-paint btn-plate w-full">Cancel</button>
                </form>
            </div>
        </div>
    </section>
</x-site-layout>
