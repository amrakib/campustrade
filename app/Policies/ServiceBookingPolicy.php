<?php

namespace App\Policies;

use App\Enums\ServiceBookingStatus;
use App\Models\ServiceBooking;
use App\Models\User;

/**
 * F13: a booking is private to its two students. The student always sees their own booking;
 * the provider sees it only once it is a real booking (paid, or free).
 */
class ServiceBookingPolicy
{
    public function view(User $user, ServiceBooking $booking): bool
    {
        return $booking->isStudent($user)
            || ($booking->isProvider($user) && $booking->isConfirmed());
    }

    /** Either side may cancel a real booking, but not within 2 hours of the start (SRS F13). */
    public function cancel(User $user, ServiceBooking $booking): bool
    {
        return $this->view($user, $booking)
            && $booking->isConfirmed()
            && $booking->canBeCancelled();
    }

    /** Both students enter the video room, from a few minutes before the start until the slot ends. */
    public function join(User $user, ServiceBooking $booking): bool
    {
        return $this->view($user, $booking) && $booking->roomIsOpen();
    }

    /** F18: the student reviews the provider once the session took place. */
    public function review(User $user, ServiceBooking $booking): bool
    {
        return $booking->isStudent($user)
            && $booking->status === ServiceBookingStatus::Completed
            && ! $user->isSuspended()
            && ! $booking->review()->exists();
    }

    /** The provider closes the session (completed or no-show) once it has started. */
    public function finish(User $user, ServiceBooking $booking): bool
    {
        return $booking->isProvider($user)
            && $booking->status === ServiceBookingStatus::Booked
            && $booking->isConfirmed()
            && $booking->starts_at->isPast();
    }
}
