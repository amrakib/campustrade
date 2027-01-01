<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Coupon;
use App\Models\Payment;
use Illuminate\Validation\ValidationException;

/**
 * F15 Coupon engine: check a code against the checkout total and say exactly why it is refused.
 * A coupon discounts the whole checkout and the platform absorbs the cost (sellers still get the full price).
 * Money is integer poisha (Tk x 100), like everywhere else in checkout.
 */
class CouponService
{
    /** The gateway needs something to charge, so a coupon never takes the last Tk 1. */
    private const LEAST_TO_PAY = 100;

    /**
     * Check a code against a total without using it (the checkout page preview).
     *
     * @return array{coupon: Coupon, discount: int} discount in poisha
     *
     * @throws ValidationException on the field coupon_code, with the reason
     */
    public function quote(string $code, int $subtotal): array
    {
        return $this->evaluate($this->find($code), $subtotal);
    }

    /**
     * Check a code and use it: locks the coupon row, checks again, counts the use. Call inside DB::transaction(),
     * so two students cannot both take the last use and a refusal rolls everything back.
     *
     * @return array{coupon: Coupon, discount: int}
     *
     * @throws ValidationException
     */
    public function redeem(string $code, int $subtotal): array
    {
        $result = $this->evaluate($this->find($code, lock: true), $subtotal);
        $result['coupon']->increment('used_count');

        return $result;
    }

    /**
     * Keep used_count honest: a use counts while its payment is open or paid, and is given back when the payment
     * fails, is cancelled or expires. Called whenever a payment row is updated (see AppServiceProvider).
     */
    public function syncPayment(Payment $payment): void
    {
        if ($payment->coupon_id === null || ! $payment->wasChanged('status')) {
            return;
        }

        $coupon = Coupon::query()->lockForUpdate()->find($payment->coupon_id);
        $counted = Payment::query()
            ->where('coupon_id', $payment->coupon_id)
            ->whereIn('status', [PaymentStatus::Initiated, PaymentStatus::Paid])
            ->count();

        // A payment that arrives after its hold ran out keeps its discount, even if the last use went to someone else meanwhile.
        $coupon?->forceFill(['used_count' => min($counted, $coupon->usage_limit ?? $counted)])->save();
    }

    /** One word for the admin list: Disabled, Scheduled, Expired, Used up or Active. */
    public function state(Coupon $coupon): string
    {
        return match (true) {
            ! $coupon->is_active => 'Disabled',
            $coupon->starts_at->isFuture() => 'Scheduled',
            $coupon->ends_at->isPast() => 'Expired',
            $coupon->isUsedUp() => 'Used up',
            default => 'Active',
        };
    }

    /** What a coupon is worth, for people: "20% off (up to Tk 200)" or "Tk 50 off". */
    public function describe(Coupon $coupon): string
    {
        if ($coupon->discount_type->value === 'percent') {
            $cap = $coupon->max_discount !== null ? ' (up to '.CartSummary::moneyFromDecimal($coupon->max_discount).')' : '';

            return rtrim(rtrim((string) $coupon->discount_value, '0'), '.').'% off'.$cap;
        }

        return CartSummary::moneyFromDecimal($coupon->discount_value).' off';
    }

    private function find(string $code, bool $lock = false): ?Coupon
    {
        $query = Coupon::query()->where('code', strtoupper(trim($code)));

        return ($lock ? $query->lockForUpdate() : $query)->first();
    }

    /**
     * @return array{coupon: Coupon, discount: int}
     */
    private function evaluate(?Coupon $coupon, int $subtotal): array
    {
        if ($coupon === null) {
            $this->refuse("That coupon code isn't valid. Check the spelling.");
        }
        if (! $coupon->is_active) {
            $this->refuse('This coupon has been switched off.');
        }
        if ($coupon->starts_at->isFuture()) {
            $this->refuse('This coupon starts on '.$coupon->starts_at->format('j M Y').'.');
        }
        if ($coupon->ends_at->isPast()) {
            $this->refuse('This coupon expired on '.$coupon->ends_at->format('j M Y').'.');
        }
        if ($coupon->isUsedUp()) {
            $this->refuse('This coupon has been fully used.');
        }

        $minimum = CartSummary::poisha($coupon->min_order_amount);
        if ($subtotal < $minimum) {
            $this->refuse('Spend at least '.CartSummary::money($minimum).' to use this coupon. Your total is '.CartSummary::money($subtotal).'.');
        }

        return ['coupon' => $coupon, 'discount' => $this->discountFor($coupon, $subtotal)];
    }

    private function discountFor(Coupon $coupon, int $subtotal): int
    {
        if ($coupon->discount_type->value === 'percent') {
            $discount = (int) round($subtotal * (float) $coupon->discount_value / 100);
            if ($coupon->max_discount !== null) {
                $discount = min($discount, CartSummary::poisha($coupon->max_discount));
            }
        } else {
            $discount = CartSummary::poisha($coupon->discount_value);
        }

        return max(0, min($discount, $subtotal - self::LEAST_TO_PAY));
    }

    /** @return never */
    private function refuse(string $reason): void
    {
        throw ValidationException::withMessages(['coupon_code' => $reason]);
    }
}
