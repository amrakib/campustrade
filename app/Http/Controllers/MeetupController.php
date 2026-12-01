<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderChanged;
use App\Http\Requests\ProposeMeetupRequest;
use App\Models\Order;
use App\Services\MeetupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** F10: propose or agree a meetup on an order. A stale page gets a message, like the other order actions. */
class MeetupController extends Controller
{
    public function __construct(private readonly MeetupService $meetups) {}

    public function propose(ProposeMeetupRequest $request, Order $order): RedirectResponse
    {
        return $this->run($order, 'Meetup proposed. It is set once the other person agrees.',
            fn () => $this->meetups->propose($order, $request->user(), trim($request->validated('location')), $request->scheduledAt()));
    }

    public function agree(Request $request, Order $order): RedirectResponse
    {
        return $this->run($order, 'Meetup agreed. See you there.', fn () => $this->meetups->agree($order, $request->user()));
    }

    private function run(Order $order, string $done, callable $action): RedirectResponse
    {
        Gate::authorize('view', $order);

        try {
            $action();
        } catch (OrderChanged $changed) {
            $done = $changed->getMessage();
        }

        return redirect()->to(route('orders.show', $order).'#meetup')->with('status', $done);
    }
}
