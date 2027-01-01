<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Enums\OrderStatus;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Exceptions\CheckoutRefusal;
use App\Models\CartItem;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** F7 Checkout: reserve the items, create one order per seller, and release holds. */
class CheckoutService
{
    public function __construct(private readonly LiveUpdates $live) {}

    /**
     * Hold the posted cart items for the buyer and create the pending payment and orders.
     * Does not call the gateway; the controller does that after this succeeds.
     *
     * @param  list<int>  $listingIds
     * @param  int  $expectedTotal  poisha total the review page showed (before any coupon)
     * @param  string|null  $couponCode  F15: a discount code, checked and counted inside the same transaction
     *
     * @throws CheckoutRefusal
     * @throws ValidationException when the coupon is refused (field coupon_code, with the reason)
     */
    public function start(User $buyer, array $listingIds, int $expectedTotal, ?string $couponCode = null): Payment
    {
        if ($buyer->isSuspended()) {
            throw CheckoutRefusal::suspended();
        }

        $this->releaseExpired();

        return DB::transaction(function () use ($buyer, $listingIds, $expectedTotal, $couponCode) {
            $ids = CartItem::query()
                ->where('user_id', $buyer->id)
                ->whereIn('listing_id', $listingIds)
                ->pluck('listing_id')
                ->all();

            if ($ids === []) {
                throw CheckoutRefusal::empty();
            }

            $old = Payment::query()
                ->where('user_id', $buyer->id)
                ->where('purpose', PaymentPurpose::Checkout)
                ->where('status', PaymentStatus::Initiated)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $oldIds = OrderItem::query()
                ->whereHas('order', fn ($q) => $q->whereIn('payment_id', $old->modelKeys()))
                ->pluck('listing_id')
                ->all();

            // Lock order is payments (above), then listings in id order, as in the callbacks, so nothing can deadlock.
            Listing::lockForCheckout(array_values(array_unique([...$ids, ...$oldIds])));
            $old->each(fn (Payment $p) => $this->cancel($p, PaymentStatus::Cancelled, 'Replaced by a new checkout'));

            $listings = Listing::lockForCheckout($ids); // re-read: the cancel may have freed some

            $bad = $listings
                ->reject(fn (Listing $l) => $l->status === ListingStatus::Active
                    && $l->type === ListingType::Sale
                    && ! $l->isOwnedBy($buyer))
                ->pluck('title')
                ->all();
            if ($listings->count() < count($ids)) {
                $bad[] = 'an item that was removed';
            }
            if ($bad !== []) {
                throw CheckoutRefusal::changed($bad);
            }

            $totalPoisha = array_sum(array_column(Offer::pricesFor($buyer, $listings), 'poisha')); // F9: agreed offer prices
            if ($totalPoisha !== $expectedTotal) {
                throw CheckoutRefusal::totalChanged(CartSummary::money($totalPoisha));
            }

            // F15: the coupon discounts the whole checkout; the platform absorbs it (orders keep the full prices).
            // Taken last, after the payments and listings are locked, so the lock order is always the same.
            $coupon = null;
            $discount = 0;
            if (filled($couponCode)) {
                ['coupon' => $coupon, 'discount' => $discount] = app(CouponService::class)->redeem($couponCode, $totalPoisha);
            }

            $expiresAt = now()->addMinutes(config('campustrade.checkout_hold_minutes'))->startOfSecond();
            $payment = new Payment([
                'purpose' => PaymentPurpose::Checkout,
                'tran_id' => 'CT'.Str::ulid(),
                'subtotal' => $totalPoisha / 100,
                'coupon_id' => $coupon?->id,
                'discount_amount' => $discount / 100,
                'amount' => ($totalPoisha - $discount) / 100,
                'expires_at' => $expiresAt,
            ]);
            $payment->forceFill(['user_id' => $buyer->id, 'status' => PaymentStatus::Initiated])->save();

            $this->createOrders($payment, $buyer, $listings);

            Listing::whereIn('id', $ids)->update(['status' => ListingStatus::Reserved, 'reserved_until' => $expiresAt]);
            $this->live->listings($ids); // viewers and other carts see "reserved" (after the commit)

            return $payment->refresh()->load('orders.items');
        });
    }

    /**
     * Create one pending_payment order per seller, with item snapshots, for the given listings.
     * Must run inside DB::transaction().
     *
     * @param  Collection<int, Listing>  $listings
     * @return Collection<int, Order>
     */
    public function createOrders(Payment $payment, User $buyer, Collection $listings): Collection
    {
        $rate = (float) config('campustrade.commission_rate');
        $prices = Offer::pricesFor($buyer, $listings); // F9: an accepted offer sets the price paid

        return $listings->groupBy('user_id')->map(function ($items, $sellerId) use ($payment, $buyer, $rate, $prices) {
            $subtotal = $items->sum(fn (Listing $l) => $prices[$l->id]['poisha']);
            $id = DB::selectOne("select nextval('orders_id_seq') as id")->id;

            $order = new Order([
                'payment_id' => $payment->id,
                'buyer_id' => $buyer->id,
                'seller_id' => $sellerId,
                'subtotal' => $subtotal / 100,
                'commission_amount' => round($subtotal * $rate) / 100,
            ]);
            $order->forceFill([
                'id' => $id,
                'number' => sprintf('CT-%s-%06d', now()->year, $id),
                'status' => OrderStatus::PendingPayment,
            ])->save();

            foreach ($items as $listing) {
                $order->items()->create([
                    'listing_id' => $listing->id,
                    'title' => $listing->title,
                    'price' => $prices[$listing->id]['poisha'] / 100,
                    'offer_id' => $prices[$listing->id]['offer_id'],
                ]);
            }

            return $order;
        })->values();
    }

    /**
     * Close an open payment: cancel its pending orders and free its still-reserved listings.
     * Does nothing unless the payment is still initiated (a paid one is never undone here).
     */
    public function cancel(Payment $payment, PaymentStatus $status, string $note): bool
    {
        $changed = DB::transaction(function () use ($payment, $status, $note) {
            $locked = Payment::query()->lockForUpdate()->find($payment->id);

            if ($locked?->status !== PaymentStatus::Initiated) {
                return false;
            }

            $locked->forceFill(['status' => $status])->save();

            $orders = $locked->orders()->where('status', OrderStatus::PendingPayment)->with('items')->get();
            $orders->each(fn (Order $order) => $order->transitionTo(OrderStatus::Cancelled, null, $note));

            $ids = $orders->flatMap->items->pluck('listing_id')->all();
            Listing::lockForCheckout($ids); // id-ordered row locks first, like start(), so a concurrent checkout can't deadlock
            Listing::query()
                ->whereIn('id', $ids)
                ->where('status', ListingStatus::Reserved)
                ->update(['status' => ListingStatus::Active, 'reserved_until' => null]);

            return true;
        });

        $payment->refresh();

        return $changed;
    }

    /** Cancel every open payment past its hold. Returns how many were released. */
    public function releaseExpired(): int
    {
        $minutes = config('campustrade.checkout_hold_minutes');

        return Payment::query()
            ->where('purpose', PaymentPurpose::Checkout)
            ->where('status', PaymentStatus::Initiated)
            ->where('expires_at', '<', now())
            ->get()
            ->filter(fn (Payment $p) => $this->cancel($p, PaymentStatus::Expired, "Payment not completed in {$minutes} minutes"))
            ->count();
    }
}
