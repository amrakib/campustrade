<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\ServiceBookingStatus;
use App\Events\ServiceBookingCancelled;
use App\Events\ServiceBookingFinished;
use App\Exceptions\ServiceBookingRefusal;
use App\Models\Payment;
use App\Models\ServiceBooking;
use App\Models\ServiceSlot;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * F13 Service slots: one student per slot and date, a video room for the session, and no
 * cancelling within 2 hours of the start. "One student per slot" is refused here with a clear
 * message and, underneath, by the PostgreSQL unique index service_bookings_one_per_slot_date
 * (two students clicking at the same second).
 */
class ServiceBookingService
{
    private const TAKEN = 'Someone just booked that session. Pick another one.';

    public function __construct(
        private readonly CheckoutService $checkout,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Book one occurrence of a weekly slot. A paid service gets a payment (the controller then
     * sends the student to the gateway); a free one is confirmed straight away.
     *
     * @throws ValidationException with a field-level message when the booking is refused
     */
    public function book(User $student, ServiceSlot $slot, Carbon $date): ServiceBooking
    {
        if ($student->isSuspended()) {
            throw ValidationException::withMessages(['session' => "Your account is suspended, so you can't book right now."]);
        }

        // Free sessions held by bookings nobody paid for, and this student's own unfinished try for this session.
        $this->releaseExpired();
        $this->unpaidPayments()
            ->where('user_id', $student->id)
            ->whereHas('serviceBooking', fn ($q) => $q->where('service_slot_id', $slot->id)->whereDate('session_date', $date))
            ->get()
            ->each(fn (Payment $p) => $this->checkout->cancel($p, PaymentStatus::Cancelled, 'Replaced by a new booking'));

        try {
            $booking = DB::transaction(function () use ($student, $slot, $date) {
                // Lock the slot row: bookings for one slot are handled one at a time.
                $locked = ServiceSlot::query()->with('listing')->lockForUpdate()->find($slot->id);
                $listing = $locked?->listing;

                if (! $locked?->is_active || $listing->type !== ListingType::Service || $listing->status !== ListingStatus::Active) {
                    throw ValidationException::withMessages(['session' => 'This session is not available right now.']);
                }
                if ($listing->isOwnedBy($student)) {
                    throw ValidationException::withMessages(['session' => "This is your own service, so you can't book it."]);
                }

                $startsAt = $locked->startsAtOn($date);
                $lastDay = today()->addWeeks((int) config('campustrade.service_booking_weeks'));
                if ($date->dayOfWeek !== $locked->day_of_week || $startsAt->isPast() || $date->gt($lastDay)) {
                    throw ValidationException::withMessages(['session' => 'Pick a session from the list.']);
                }

                $taken = ServiceBooking::query()
                    ->where('service_slot_id', $locked->id)
                    ->whereDate('session_date', $date)
                    ->where('status', '!=', ServiceBookingStatus::Cancelled)
                    ->exists();
                if ($taken) {
                    throw ValidationException::withMessages(['session' => self::TAKEN]);
                }

                $price = CartSummary::poisha($listing->price);
                $payment = null;
                if ($price > 0) {
                    $payment = new Payment([
                        'purpose' => PaymentPurpose::Service,
                        'tran_id' => 'CT'.Str::ulid(),
                        'subtotal' => $price / 100,
                        'amount' => $price / 100,
                        'expires_at' => now()->addMinutes((int) config('campustrade.checkout_hold_minutes'))->startOfSecond(),
                    ]);
                    $payment->forceFill(['user_id' => $student->id, 'status' => PaymentStatus::Initiated])->save();
                }

                $booking = new ServiceBooking([
                    'service_slot_id' => $locked->id,
                    'payment_id' => $payment?->id,
                    'session_date' => $date->toDateString(),
                    'starts_at' => $startsAt,
                    'price' => $price / 100,                                   // snapshot: a later price edit doesn't change this booking
                    'meeting_url' => $payment ? null : $this->newRoomUrl(),    // a paid booking gets its room once it is paid
                ]);
                $booking->forceFill(['student_id' => $student->id, 'status' => ServiceBookingStatus::Booked])->save();

                return $booking->setRelation('payment', $payment);
            });
        } catch (QueryException $e) {
            if (ServiceBooking::isDoubleBooking($e)) {
                throw ValidationException::withMessages(['session' => self::TAKEN]);
            }
            throw $e;
        }

        if ($booking->payment === null) {
            $this->announce($booking);
        }

        return $booking;
    }

    /**
     * Keep a booking in step with its payment. Called whenever a payment row is updated
     * (see AppServiceProvider), so it runs in the same transaction as the payment change.
     */
    public function syncPayment(Payment $payment): void
    {
        if ($payment->purpose !== PaymentPurpose::Service || ! $payment->wasChanged('status')) {
            return;
        }

        $booking = ServiceBooking::query()->where('payment_id', $payment->id)->lockForUpdate()->first();
        if ($booking?->status !== ServiceBookingStatus::Booked || $booking->meeting_url !== null) {
            return; // already confirmed or cancelled; a payment that arrives after the hold ran out is shown as a refund due
        }

        if ($payment->status === PaymentStatus::Paid) {
            $booking->forceFill(['meeting_url' => $this->newRoomUrl()])->save();
            DB::afterCommit(fn () => $this->announce($booking));
        } elseif ($payment->status !== PaymentStatus::Initiated) {
            // failed, cancelled or expired: the slot is free again
            $booking->forceFill(['status' => ServiceBookingStatus::Cancelled, 'cancelled_at' => now()])->save();
        }
    }

    /**
     * Cancel a confirmed booking. Either student may do it, but not within 2 hours of the start.
     *
     * @throws ServiceBookingRefusal
     */
    public function cancel(ServiceBooking $booking, User $by): ServiceBooking
    {
        $booking = DB::transaction(function () use ($booking, $by) {
            // Read the row again under a lock, so a double click or a second tab can't cancel twice.
            $locked = ServiceBooking::query()->with(['slot.listing.seller', 'student', 'payment'])->lockForUpdate()->find($booking->id);

            if ($locked->status !== ServiceBookingStatus::Booked) {
                throw ServiceBookingRefusal::stale();
            }
            if (! $locked->canBeCancelled()) {
                throw ServiceBookingRefusal::tooLate();
            }
            if (Gate::forUser($by)->denies('cancel', $locked)) {
                throw ServiceBookingRefusal::stale();
            }

            $locked->forceFill(['status' => ServiceBookingStatus::Cancelled, 'cancelled_at' => now()])->save();
            ServiceBookingCancelled::dispatch($locked);

            return $locked;
        });

        $other = $booking->isStudent($by) ? $booking->provider() : $booking->student;
        $this->notifications->notify($other, 'service', 'Session cancelled',
            "{$by->name} cancelled {$booking->slot->listing->title} on {$this->when($booking)}.",
            route('service-bookings.show', $booking), email: true);

        return $booking;
    }

    /**
     * The provider closes a session that has started: it took place, or the student didn't turn up.
     *
     * @throws ServiceBookingRefusal
     */
    public function finish(ServiceBooking $booking, User $provider, ServiceBookingStatus $outcome): ServiceBooking
    {
        $booking = DB::transaction(function () use ($booking, $provider, $outcome) {
            $locked = ServiceBooking::query()->with(['slot.listing.seller', 'student', 'payment'])->lockForUpdate()->find($booking->id);

            if (Gate::forUser($provider)->denies('finish', $locked)
                || ! in_array($outcome, [ServiceBookingStatus::Completed, ServiceBookingStatus::NoShow], true)) {
                throw ServiceBookingRefusal::stale();
            }

            $locked->forceFill(['status' => $outcome])->save();
            ServiceBookingFinished::dispatch($locked);

            return $locked;
        });

        $this->notifications->notify($booking->student, 'service',
            $outcome === ServiceBookingStatus::Completed ? 'Session completed' : 'Marked as no-show',
            $outcome === ServiceBookingStatus::Completed
                ? "{$provider->name} marked {$booking->slot->listing->title} as completed."
                : "{$provider->name} marked you as absent for {$booking->slot->listing->title} on {$this->when($booking)}.",
            route('service-bookings.show', $booking));

        return $booking;
    }

    /** Cancel every unpaid booking past its hold. Returns how many were released. */
    public function releaseExpired(): int
    {
        $minutes = config('campustrade.checkout_hold_minutes');

        return $this->unpaidPayments()
            ->where('expires_at', '<', now())
            ->get()
            ->filter(fn (Payment $p) => $this->checkout->cancel($p, PaymentStatus::Expired, "Payment not completed in {$minutes} minutes"))
            ->count();
    }

    private function unpaidPayments()
    {
        return Payment::query()
            ->where('purpose', PaymentPurpose::Service)
            ->where('status', PaymentStatus::Initiated);
    }

    /** A private video room: the long random name is what keeps strangers out. */
    private function newRoomUrl(): string
    {
        return config('campustrade.service_video_url').'/CampusTrade-'.Str::random(24);
    }

    private function when(ServiceBooking $booking): string
    {
        return $booking->starts_at->format('D j M, g:i A');
    }

    private function announce(ServiceBooking $booking): void
    {
        $booking->load(['slot.listing.seller', 'student']);
        $title = $booking->slot->listing->title;
        $url = route('service-bookings.show', $booking);

        $this->notifications->notify($booking->student, 'service', 'Session booked',
            "Your session for {$title} on {$this->when($booking)} is booked.", $url);
        $this->notifications->notify($booking->provider(), 'service', 'New session booking',
            "{$booking->student->name} booked {$title} on {$this->when($booking)}.", $url, email: true);
    }
}
