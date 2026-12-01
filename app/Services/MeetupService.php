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
    public function propose(Order $order, User $user, string $location, Carbon $at): Order
    {
        return $this->act($order, $user, 'arrangeMeetup', function (Order $o) use ($user, $location, $at) {
            $meetup = $o->meetup ?? $o->meetup()->make();
            $meetup->forceFill([
                'location' => $location,
                'scheduled_at' => $at,
                'proposed_by' => $user->id,
                'status' => MeetupStatus::Proposed,
                'agreed_at' => null,
            ])->save();
        });
    }

    public function agree(Order $order, User $user): Order
    {
        return $this->act($order, $user, 'agreeMeetup', fn (Order $o) => $o->meetup->forceFill(['status' => MeetupStatus::Agreed, 'agreed_at' => now()])->save());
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
