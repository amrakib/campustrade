<?php

namespace App\Listeners;

use App\Enums\OfferStatus;
use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Models\Offer;

/** F9: once an order is paid (placed), the accepted offers it was priced with are used up. Runs after the commit. */
class MarkOfferUsed
{
    public function handle(OrderStatusChanged $event): void
    {
        if ($event->order->status !== OrderStatus::Placed) {
            return;
        }

        $ids = $event->order->items()->whereNotNull('offer_id')->pluck('offer_id');

        if ($ids->isNotEmpty()) {
            Offer::whereIn('id', $ids)->where('status', OfferStatus::Accepted)->update(['status' => OfferStatus::Used, 'updated_at' => now()]);
        }
    }
}
