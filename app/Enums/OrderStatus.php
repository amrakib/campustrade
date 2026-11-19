<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/**
 * F8 order lifecycle: Placed → Confirmed → Handed over → Completed, or Cancelled.
 * PendingPayment is the internal state while the SSLCommerz payment is open (F7).
 */
enum OrderStatus: string
{
    use EnumHelpers;

    case PendingPayment = 'pending_payment';
    case Placed = 'placed';
    case Confirmed = 'confirmed';
    case HandedOver = 'handed_over';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PendingPayment => [self::Placed, self::Cancelled],
            self::Placed => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::HandedOver, self::Cancelled],
            self::HandedOver => [self::Completed],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    /** Orders in these states block deleting their listings (F1). */
    public function isActive(): bool
    {
        return in_array($this, [self::PendingPayment, self::Placed, self::Confirmed, self::HandedOver], true);
    }
}
