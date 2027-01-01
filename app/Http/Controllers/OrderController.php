<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\CartSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** F8: My Orders (buying and selling) and one order with its status timeline. */
class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'selling' ? 'selling' : 'buying';
        $user = $request->user();

        $orders = Order::query()
            ->where($tab === 'selling' ? 'seller_id' : 'buyer_id', $user->id)
            ->wasPlaced()
            ->with(['items.listing.images', 'buyer', 'seller'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('orders.index', ['orders' => $orders, 'tab' => $tab]);
    }

    public function show(Request $request, Order $order): View|RedirectResponse
    {
        // Never-placed orders (unpaid or abandoned checkouts) aren't real: the buyer belongs on the checkout result.
        if (! $order->hasBeenPlaced()) {
            abort_unless($order->buyer_id === $request->user()->id, 404);

            return redirect()->route('checkout.result', $order->payment->tran_id);
        }

        Gate::authorize('view', $order);

        $order->load(['items.listing.images', 'buyer', 'seller', 'payment', 'statusHistories.changedBy', 'meetup', 'review.reviewer']); // F10: the meetup panel; F18: the review
        $paid = CartSummary::money($order->paidPoisha());
        $discount = CartSummary::poisha($order->subtotal) - $order->paidPoisha();

        return view('orders.show', [
            'order' => $order,
            'total' => CartSummary::moneyFromDecimal($order->subtotal),
            'paid' => $paid, // less than the total when a coupon was used (F15)
            'discount' => $discount > 0 ? CartSummary::money($discount) : null,
            'refunded' => $order->status === OrderStatus::Cancelled && $order->payment->status === PaymentStatus::Paid ? $paid : null,
        ]);
    }
}
