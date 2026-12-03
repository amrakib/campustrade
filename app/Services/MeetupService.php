<?php

namespace App\Services;

use App\Enums\MeetupStatus;
use App\Exceptions\OrderChanged;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * F10: the buyer and seller of a confirmed order agree where and when to meet. Like OrderService, each
 * action locks the order row and re-checks the policy on it. One meetup per order: a new proposal replaces it.
 */
class MeetupService
{
    public function __construct(
        private readonly LiveUpdates $live,
        private readonly NotificationService $notifications,
    ) {}

    public function propose(Order $order, User $user, string $location, Carbon $at): Order
    {
        $o = $this->act($order, $user, 'arrangeMeetup', function (Order $o) use ($user, $location, $at) {
            $meetup = $o->meetup ?? $o->meetup()->make();
            $meetup->forceFill([
                'location' => $location,
                'scheduled_at' => $at,
                'proposed_by' => $user->id,
                'status' => MeetupStatus::Proposed,
                'agreed_at' => null,
            ])->save();
        });

        return tap($o, fn () => $this->tellOther($o, $user, 'suggested meeting'));
    }

    public function agree(Order $order, User $user): Order
    {
        $o = $this->act($order, $user, 'agreeMeetup', fn (Order $o) => $o->meetup->forceFill(['status' => MeetupStatus::Agreed, 'agreed_at' => now()])->save());

        return tap($o, fn () => $this->tellOther($o, $user, 'agreed to meet'));
    }

    /** Live: the other party's order page refreshes, and they read who suggested or agreed what. */
    private function tellOther(Order $order, User $user, string $did): void
    {
        $order->loadMissing(['buyer', 'seller']);
        $other = $user->is($order->buyer) ? $order->seller : $order->buyer;
        $when = $order->meetup->scheduled_at->format('j M, g:i a');
        $message = "{$user->name} {$did} at {$order->meetup->location}, {$when} ({$order->number}).";
        $url = route('orders.show', $order);

        // F17: stored first, so the navbar counts sent with the live message already include it.
        $this->notifications->notify($other, 'meetup', 'Meetup update', $message, $url, toast: false);
        $this->live->user($other, ['order:'.$order->number], $message, $url);
    }

    private function act(Order $order, User $user, string $ability, callable $change): Order
    {
        return DB::transaction(function () use ($order, $user, $ability, $change) {
            $locked = Order::query()->lockForUpdate()->with('meetup')->findOrFail($order->id);

            if (! Gate::forUser($user)->allows($ability, $locked)) {
                throw OrderChanged::stale();
            }
            $change($locked);

            return $locked->fresh('meetup');
        });
    }
}
