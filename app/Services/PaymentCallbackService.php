<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentGatewayError;
use App\Models\CartItem;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\PaymentGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/** F7: turn a gateway callback (success, fail, cancel) into order and listing changes. Safe to call twice. */
class PaymentCallbackService
{
    private const REFUND_NOTE = 'Items were sold before your payment arrived; refunded to your wallet';

    public function __construct(
        private PaymentGateway $gateway,
        private CheckoutService $checkout,
        private WalletService $wallets,
        private WishlistService $wishlist,
    ) {}

    /** @param  'success'|'fail'|'cancel'  $outcome */
    public function handle(string $tranId, string $outcome, array $payload): ?Payment
    {
        $payment = Payment::where('tran_id', $tranId)->first();
        if (! $payment) {
            return null;
        }

        // Success is checked with the gateway's validation API; fail and cancel only carry the gateway's signature.
        if ($outcome !== 'success' && ! $this->gateway->isGenuineCallback($payload)) {
            Log::warning('Unsigned payment callback ignored', ['tran_id' => $tranId, 'outcome' => $outcome]);

            return $payment;
        }

        match ($outcome) {
            'fail' => $this->checkout->cancel($payment, PaymentStatus::Failed, 'Payment failed'),
            'cancel' => $this->checkout->cancel($payment, PaymentStatus::Cancelled, 'Payment cancelled'),
            'success' => $this->success($payment, is_string($v = $payload['val_id'] ?? null) ? $v : ''),
            default => throw new InvalidArgumentException("Unknown payment outcome [{$outcome}]."),
        };

        return $payment->refresh()->load('orders.items');
    }

    private function success(Payment $payment, string $valId): void
    {
        // Already settled: skip the gateway round trip. Expired, failed and cancelled still take the late path.
        if ($payment->status === PaymentStatus::Paid) {
            return;
        }

        try {
            $result = $this->gateway->validate($valId);
        } catch (PaymentGatewayError $e) {
            // Transient: leave the payment open so the next callback (or the late path) can still settle it.
            Log::warning('Payment validation unavailable', ['tran_id' => $payment->tran_id, 'error' => $e->getMessage()]);

            return;
        }

        $verified = in_array($result['status'] ?? '', ['VALID', 'VALIDATED'], true)
            && ($result['tran_id'] ?? null) === $payment->tran_id
            && CartSummary::poisha($result['amount'] ?? 0) === CartSummary::poisha($payment->amount)
            && ($result['currency'] ?? null) === 'BDT';

        if (! $verified) {
            Log::warning('Payment could not be verified', ['tran_id' => $payment->tran_id, 'result' => $result]);
            $this->checkout->cancel($payment, PaymentStatus::Failed, 'Payment could not be verified');

            return;
        }

        DB::transaction(function () use ($payment, $valId, $result) {
            $locked = Payment::query()->lockForUpdate()->find($payment->id);
            if ($locked->status === PaymentStatus::Paid) {
                return; // a duplicate callback got here first
            }
            $late = $locked->status !== PaymentStatus::Initiated;

            $orders = $locked->orders()->with('items')->get();
            $listings = Listing::lockForCheckout($orders->flatMap->items->pluck('listing_id')->all());
            $wanted = $late ? ListingStatus::Active : ListingStatus::Reserved;
            $free = $listings->every(fn (Listing $l) => $l->status === $wanted)
                // A late payment gets orders at today's prices, so they must still add up to the same total (before any coupon).
                && (! $late || array_sum(array_column(Offer::pricesFor($locked->user, $listings), 'poisha')) === CartSummary::poisha($locked->subtotal));

            $locked->forceFill([
                'status' => PaymentStatus::Paid,
                'paid_at' => now(),
                'val_id' => $valId,
                'gateway_payload' => $result['raw'] ?? [],
            ])->save();

            if ($free) {
                // A late payment gets fresh orders; the expired ones stay cancelled.
                ($late ? $this->checkout->createOrders($locked, $locked->user, $listings) : $orders)
                    ->each(fn (Order $o) => $o->transitionTo(OrderStatus::Placed));
                Listing::whereIn('id', $listings->modelKeys())->update(['status' => ListingStatus::Sold, 'reserved_until' => null]);
                CartItem::where('user_id', $locked->user_id)->whereIn('listing_id', $listings->modelKeys())->delete();
                $listings->each(fn (Listing $l) => $this->wishlist->announceSold($l, $locked->user_id)); // F14

                return;
            }

            // Free whatever is still held for this payment; nothing else will release it now.
            // A late payment holds nothing: any reserved listing belongs to another buyer.
            if (! $late) {
                Listing::putBackOnSale($listings->modelKeys(), ListingStatus::Reserved);
            }

            foreach ($orders as $order) {
                if ($order->status === OrderStatus::Cancelled) {
                    $order->forceFill(['cancellation_reason' => self::REFUND_NOTE])->save();
                } elseif (! $order->status->isFinal()) {
                    $order->transitionTo(OrderStatus::Cancelled, null, self::REFUND_NOTE);
                }
            }

            // Rentals and service bookings refund a late payment themselves, when they follow it (syncPayment).
            if ($locked->purpose === PaymentPurpose::Checkout) {
                $this->wallets->refundPayment($locked, 'the items were sold before your payment arrived');
            }
        });
    }
}
