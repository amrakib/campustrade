<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderChanged;
use App\Http\Requests\CancelOrderRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * F8: the buttons on an order page. Only the buyer and seller get past "view";
 * whether the action is allowed right now is checked by OrderService on the locked row,
 * so a stale page or double click gets a friendly message instead of an error.
 */
class OrderActionController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function confirm(Request $request, Order $order): RedirectResponse
    {
        return $this->run($order, 'Order confirmed.', fn () => $this->orders->confirm($order, $request->user()));
    }

    public function handOver(Request $request, Order $order): RedirectResponse
    {
        return $this->run($order, 'Marked as handed over.', fn () => $this->orders->markHandedOver($order, $request->user()));
    }

    public function cancel(CancelOrderRequest $request, Order $order): RedirectResponse
    {
        return $this->run($order, 'Order cancelled.', fn () => $this->orders->cancel($order, $request->user(), $request->validated('reason')));
    }

    public function complete(Request $request, Order $order): RedirectResponse
    {
        return $this->run($order, 'Thanks, the order is complete.', fn () => $this->orders->completeByBuyer($order, $request->user()));
    }

    private function run(Order $order, string $done, callable $action): RedirectResponse
    {
        Gate::authorize('view', $order);

        try {
            $action();
        } catch (OrderChanged $changed) {
            $done = $changed->getMessage();
        }

        return redirect()->route('orders.show', $order)->with('status', $done);
    }
}
