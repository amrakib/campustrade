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
            ->where('status', '!=', OrderStatus::PendingPayment)
            ->with(['items', 'buyer', 'seller'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('orders.index', ['orders' => $orders, 'tab' => $tab]);
    }

    public function show(Request $request, Order $order): View|RedirectResponse
    {
        // Unpaid orders are not real yet: the buyer belongs on the checkout result, everyone else gets 404.
        if ($order->status === OrderStatus::PendingPayment) {
            abort_unless($order->buyer_id === $request->user()->id, 404);

            return redirect()->route('checkout.result', $order->payment->tran_id);
        }

        Gate::authorize('view', $order);

        $order->load(['items', 'buyer', 'seller', 'payment', 'statusHistories.changedBy']);
        $refundDue = $order->status === OrderStatus::Cancelled && $order->payment->status === PaymentStatus::Paid;

        return view('orders.show', [
            'order' => $order,
            'total' => CartSummary::moneyFromDecimal($order->subtotal),
            'refundDue' => $refundDue ? CartSummary::moneyFromDecimal($order->subtotal) : null,
        ]);
    }
}
