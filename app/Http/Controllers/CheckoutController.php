<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Exceptions\CheckoutRefusal;
use App\Exceptions\PaymentGatewayError;
use App\Http\Requests\CheckoutRequest;
use App\Models\Payment;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\CouponService;
use App\Services\Payments\PaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** F7 Checkout: review the cart, start the payment, show the outcome. */
class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
        private readonly CheckoutService $checkout,
        private readonly CouponService $coupons,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $summary = $this->cart->summary($request->user());

        if ($summary->availableCount === 0) {
            return redirect()->route('cart.index')->with('status', CheckoutRefusal::empty()->getMessage());
        }

        $groups = $summary->groups
            ->map(fn (array $group) => [...$group, 'items' => $group['items']->filter->isAvailable()->values()])
            ->reject(fn (array $group) => $group['items']->isEmpty());

        // F15: "Apply" on the coupon box reloads this page with ?coupon=CODE to show the discount before paying.
        $couponCode = is_string($code = $request->query('coupon')) ? trim($code) : '';
        $quote = null;
        $couponError = null;
        if ($couponCode !== '') {
            try {
                $quote = $this->coupons->quote($couponCode, $summary->total);
            } catch (ValidationException $e) {
                $couponError = $e->errors()['coupon_code'][0];
            }
        }

        return view('checkout.show', [
            'summary' => $summary, 'groups' => $groups,
            'total' => $summary->total - ($quote['discount'] ?? 0), // integer poisha, after the coupon
            'quote' => $quote, 'couponCode' => $couponCode, 'couponError' => $couponError,
        ]);
    }

    public function store(CheckoutRequest $request, PaymentGateway $gateway): RedirectResponse
    {
        $user = $request->user();

        try {
            $payment = $this->checkout->start($user, $request->validated('listing_ids'), (int) $request->validated('expected_total'), $request->validated('coupon_code'));
        } catch (CheckoutRefusal $refusal) {
            return redirect()->route('checkout.show')->with('status', $refusal->getMessage());
        }

        try {
            return redirect()->away($gateway->start($payment, $user));
        } catch (PaymentGatewayError) {
            $this->checkout->cancel($payment, PaymentStatus::Cancelled, 'Payment service unavailable');

            return redirect()->route('checkout.show')
                ->with('status', "The payment service didn't respond. Nothing was charged; try again.");
        }
    }

    public function result(Payment $payment): View|RedirectResponse
    {
        // F11: a rental's payment has no orders; its outcome is shown on the rental page.
        if ($payment->purpose === PaymentPurpose::Rental && $payment->rental) {
            return redirect()->route('rentals.show', $payment->rental);
        }

        // F13: the same for a service booking's payment.
        if ($payment->purpose === PaymentPurpose::Service && $payment->serviceBooking) {
            return redirect()->route('service-bookings.show', $payment->serviceBooking);
        }

        $orders = $payment->orders()->with('items', 'seller')->get();
        $closed = [OrderStatus::Cancelled, OrderStatus::PendingPayment];

        return view('checkout.result', [
            'payment' => $payment,
            'placed' => $orders->reject(fn ($o) => in_array($o->status, $closed, true)),
            'cancelled' => $orders->where('status', OrderStatus::Cancelled),
        ]);
    }
}
