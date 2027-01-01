<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Exceptions\RentalChanged;
use App\Models\Listing;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * F11 Rental booking: hold the dates, charge daily rate x days plus the deposit, and let the
 * rental follow its payment. Overlaps are refused here with a clear message and, underneath,
 * by the PostgreSQL constraint rentals_no_overlap (two students clicking at the same second).
 */
class RentalBookingService
{
    private const TAKEN = 'Those dates are already booked. Pick dates that are free.';

    public function __construct(
        private readonly CheckoutService $checkout,
        private readonly NotificationService $notifications,
        private readonly WalletService $wallets,
    ) {}

    /**
     * Create the rental (pending_payment) and its payment. Does not call the gateway;
     * the controller does that after this succeeds.
     *
     * @throws ValidationException with a field-level message when the booking is refused
     */
    public function book(User $renter, Listing $listing, Carbon $start, Carbon $end): Rental
    {
        if ($renter->isSuspended()) {
            throw ValidationException::withMessages(['listing' => "Your account is suspended, so you can't rent right now."]);
        }
        if ($listing->isOwnedBy($renter)) {
            throw ValidationException::withMessages(['listing' => "This is your own listing, so you can't rent it."]);
        }

        // Free dates held by bookings nobody paid for, and this student's own unfinished try for this item.
        $this->releaseExpired();
        $this->unpaidPayments()
            ->where('user_id', $renter->id)
            ->whereHas('rental', fn ($q) => $q->where('listing_id', $listing->id))
            ->get()
            ->each(fn (Payment $p) => $this->checkout->cancel($p, PaymentStatus::Cancelled, 'Replaced by a new booking'));

        try {
            return DB::transaction(function () use ($renter, $listing, $start, $end) {
                // Lock the listing row: bookings for one item are handled one at a time.
                $locked = Listing::lockForCheckout([$listing->id])->first();
                if ($locked?->type !== ListingType::Rent || $locked->status !== ListingStatus::Active) {
                    throw ValidationException::withMessages(['listing' => 'This item is not available to rent right now.']);
                }

                $taken = Rental::query()
                    ->where('listing_id', $locked->id)
                    ->whereIn('status', RentalStatus::blocking())
                    ->whereDate('start_date', '<=', $end)
                    ->whereDate('end_date', '>=', $start)
                    ->exists();
                if ($taken) {
                    throw ValidationException::withMessages(['start_date' => self::TAKEN]);
                }

                $days = Rental::daysBetween($start, $end);
                $rent = Rental::rentPoisha($locked->daily_rate, $days);          // daily rate x days
                $total = $rent + CartSummary::poisha($locked->deposit_amount);   // plus the deposit

                $payment = new Payment([
                    'purpose' => PaymentPurpose::Rental,
                    'tran_id' => 'CT'.Str::ulid(),
                    'subtotal' => $total / 100,
                    'amount' => $total / 100,
                    'expires_at' => now()->addMinutes((int) config('campustrade.checkout_hold_minutes'))->startOfSecond(),
                ]);
                $payment->forceFill(['user_id' => $renter->id, 'status' => PaymentStatus::Initiated])->save();

                $rental = new Rental([
                    'listing_id' => $locked->id,
                    'payment_id' => $payment->id,
                    'start_date' => $start->toDateString(),
                    'end_date' => $end->toDateString(),
                    'daily_rate' => $locked->daily_rate,       // snapshots: a later price edit doesn't change this booking
                    'rental_amount' => $rent / 100,
                    'deposit_amount' => $locked->deposit_amount,
                ]);
                $rental->forceFill(['renter_id' => $renter->id, 'status' => RentalStatus::PendingPayment])->save();

                return $rental->setRelation('payment', $payment);
            });
        } catch (QueryException $e) {
            if (Rental::isOverlapViolation($e)) {
                throw ValidationException::withMessages(['start_date' => self::TAKEN]);
            }
            throw $e;
        }
    }

    /**
     * Keep a rental in step with its payment. Called whenever a payment row is updated
     * (see AppServiceProvider), so it runs in the same transaction as the payment change.
     */
    public function syncPayment(Payment $payment): void
    {
        if ($payment->purpose !== PaymentPurpose::Rental || ! $payment->wasChanged('status')) {
            return;
        }

        $rental = Rental::query()->where('payment_id', $payment->id)->lockForUpdate()->first();
        if ($rental?->status === RentalStatus::Cancelled && $payment->status === PaymentStatus::Paid) {
            $this->wallets->refundPayment($payment, 'your payment arrived after the dates were released');
        }
        if ($rental?->status !== RentalStatus::PendingPayment) {
            return;
        }

        if ($payment->status === PaymentStatus::Paid) {
            $rental->forceFill(['status' => RentalStatus::Confirmed])->save();
            DB::afterCommit(fn () => $this->announce($rental));
        } elseif ($payment->status !== PaymentStatus::Initiated) {
            $rental->forceFill(['status' => RentalStatus::Cancelled])->save(); // failed, cancelled or expired: dates are free again
        }
    }

    /**
     * Either student calls a paid booking off before the item is picked up. The renter gets everything back
     * (rent and deposit) in their wallet, and the dates are free again.
     *
     * @throws RentalChanged
     */
    public function cancel(Rental $rental, User $by): Rental
    {
        $rental = DB::transaction(function () use ($rental, $by) {
            $locked = Rental::query()->lockForUpdate()->findOrFail($rental->id);
            $locked->load(['listing.seller', 'renter', 'payment']);
            if (Gate::forUser($by)->denies('cancel', $locked)) {
                throw RentalChanged::stale();
            }

            $locked->forceFill(['status' => RentalStatus::Cancelled])->save();
            $this->wallets->refundPayment($locked->payment, "the rental of {$locked->listing->title} was cancelled");

            return $locked;
        });

        $other = $rental->isRenter($by) ? $rental->owner() : $rental->renter;
        $this->notifications->notify($other, 'rental', 'Rental cancelled',
            "{$by->name} cancelled the rental of {$rental->listing->title} from {$rental->start_date->format('j M')} to {$rental->end_date->format('j M')}.",
            route('rentals.show', $rental), email: true);

        return $rental;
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
            ->where('purpose', PaymentPurpose::Rental)
            ->where('status', PaymentStatus::Initiated);
    }

    private function announce(Rental $rental): void
    {
        $rental->load(['listing.seller', 'renter']);
        $dates = $rental->start_date->format('j M').' to '.$rental->end_date->format('j M');
        $url = route('rentals.show', $rental);

        $this->notifications->notify($rental->renter, 'rental', 'Rental confirmed',
            "Your booking for {$rental->listing->title} ({$dates}) is confirmed.", $url);
        $this->notifications->notify($rental->owner(), 'rental', 'New rental booking',
            "{$rental->renter->name} booked {$rental->listing->title} for {$dates}.", $url, email: true);
    }
}
