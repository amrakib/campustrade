<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Enums\OrderStatus;
use App\Exceptions\HandoverCodeWrong;
use App\Exceptions\InvalidOrderTransition;
use App\Exceptions\OrderChanged;
use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * F8: the actions that move an order along. Each locks the order row, re-checks
 * the policy on the locked row (the page may be stale) and moves the status
 * only through Order::transitionTo().
 */
class OrderService
{
    public function __construct(private readonly WalletService $wallets) {}

    /** Confirming makes the order eligible for handover, so it gets the buyer's one-time code (F10). */
    public function confirm(Order $order, User $seller): Order
    {
        return $this->act($order, $seller, 'confirm', function (Order $o) use ($seller) {
            $o->transitionTo(OrderStatus::Confirmed, $seller);
            $o->forceFill(['handover_code' => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT)])->save();
        });
    }

    /**
     * F10: the seller enters the buyer's code. A right code hands the order over; a wrong one counts
     * towards the lock. The count is committed before the error is raised, so it survives the failed request.
     *
     * @throws HandoverCodeWrong
     */
    public function markHandedOver(Order $order, User $seller, string $code): Order
    {
        $max = (int) config('campustrade.handover_max_attempts');

        $result = DB::transaction(function () use ($order, $seller, $code, $max) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->seller_id === $seller->id && $locked->status === OrderStatus::Confirmed && $locked->isHandoverLocked()) {
                throw HandoverCodeWrong::locked();
            }
            if (! Gate::forUser($seller)->allows('handOver', $locked)) {
                throw OrderChanged::stale();
            }

            if (! hash_equals((string) $locked->handover_code, $code)) {
                $attempts = $locked->handover_attempts + 1;
                $locked->forceFill([
                    'handover_attempts' => $attempts,
                    'handover_locked_at' => $attempts >= $max ? now() : null,
                ])->save();

                return $max - $attempts; // tries left
            }

            $locked->transitionTo(OrderStatus::HandedOver, $seller);

            return $locked->fresh(['items.listing', 'statusHistories']);
        });

        if (is_int($result)) {
            throw HandoverCodeWrong::wrong($result);
        }

        return $result;
    }

    public function completeByBuyer(Order $order, User $buyer): Order
    {
        return $this->act($order, $buyer, 'complete', function (Order $o) use ($buyer) {
            $o->transitionTo(OrderStatus::Completed, $buyer);
            $this->wallets->creditSale($o); // F20: the sale pays out in the same transaction
        });
    }

    /** Cancel, and put the items back on sale. The buyer has already paid, so a refund becomes due. */
    public function cancel(Order $order, User $actor, ?string $reason): Order
    {
        $note = filled($reason) ? trim($reason)
            : ($order->seller_id === $actor->id ? 'Cancelled by the seller' : 'Cancelled by the buyer');

        return $this->act($order, $actor, 'cancel', function (Order $o) use ($actor, $note) {
            $o->transitionTo(OrderStatus::Cancelled, $actor, $note);

            // Order row first (locked in act()), then its listings, in id order.
            $ids = $o->items()->pluck('listing_id')->all();
            Listing::lockForCheckout($ids);
            Listing::whereIn('id', $ids)->where('status', ListingStatus::Sold)
                ->update(['status' => ListingStatus::Active, 'reserved_until' => null]);
        });
    }

    /** Complete handed-over orders the buyer hasn't confirmed within the window. Returns how many. */
    public function autoComplete(): int
    {
        $hours = (int) config('campustrade.order_auto_complete_hours');

        return Order::query()
            ->where('status', OrderStatus::HandedOver)
            ->where('handed_over_at', '<=', now()->subHours($hours))
            ->pluck('id')
            ->filter(fn (int $id) => DB::transaction(function () use ($id, $hours) {
                $locked = Order::query()->lockForUpdate()->find($id);
                if ($locked?->status !== OrderStatus::HandedOver) {
                    return false; // the buyer confirmed meanwhile
                }
                $locked->transitionTo(OrderStatus::Completed, null, "Completed automatically {$hours} hours after handover");
                $this->wallets->creditSale($locked); // F20

                return true;
            }))
            ->count();
    }

    private function act(Order $order, User $actor, string $ability, callable $change): Order
    {
        return DB::transaction(function () use ($order, $actor, $ability, $change) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! Gate::forUser($actor)->allows($ability, $locked)) {
                throw OrderChanged::stale();
            }

            try {
                $change($locked);
            } catch (InvalidOrderTransition) {
                throw OrderChanged::stale();
            }

            return $locked->fresh(['items.listing', 'statusHistories']);
        });
    }
}
