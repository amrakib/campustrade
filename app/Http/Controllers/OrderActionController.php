<?php

namespace App\Http\Controllers;

use App\Exceptions\HandoverCodeWrong;
use App\Exceptions\OrderChanged;
use App\Http\Requests\CancelOrderRequest;
use App\Http\Requests\HandOverRequest;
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

    /** F10: a wrong code comes back under the code field, with the tries left. */
    public function handOver(HandOverRequest $request, Order $order): RedirectResponse
    {
        try {
            return $this->run($order, 'Handover confirmed. The buyer now has 24 hours to say they got it.',
                fn () => $this->orders->markHandedOver($order, $request->user(), $request->validated('code')));
        } catch (HandoverCodeWrong $wrong) {
            return redirect()->route('orders.show', $order)->withErrors(['code' => $wrong->getMessage()]);
        }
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
