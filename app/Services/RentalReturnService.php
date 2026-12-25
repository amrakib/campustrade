<?php

namespace App\Services;

use App\Enums\RentalStatus;
use App\Events\RentalSettled;
use App\Exceptions\RentalChanged;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * F12 Rental return and deposit: the owner hands the item over (confirmed -> active), then checks it
 * back in (active -> returned). On return the late fee (daily rate x days late) and any damage fee
 * come out of the deposit and the rest is refunded. Each step locks the rental row and re-checks
 * the policy on the locked row, so a double click or a stale page can't settle twice.
 */
class RentalReturnService
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly WalletService $wallets,
    ) {}

    /** @throws RentalChanged */
    public function pickUp(Rental $rental, User $owner): Rental
    {
        $rental = $this->act($rental, $owner, 'pickUp', fn (Rental $r) => $r->forceFill([
            'status' => RentalStatus::Active,
            'picked_up_at' => now(),
        ])->save());

        $this->notifications->notify($rental->renter, 'rental', 'Rental picked up',
            "You have {$rental->listing->title} until {$rental->end_date->format('j M')}. Each late day costs ".CartSummary::moneyFromDecimal($rental->daily_rate).' from your deposit.',
            route('rentals.show', $rental));

        return $rental;
    }

    /**
     * Check the item back in and settle the deposit.
     *
     * @param  Carbon  $returnedOn  the day the item came back (decides the late days)
     * @param  int  $damagePoisha  damage fee the owner charges, in poisha (0 = none)
     *
     * @throws RentalChanged
     */
    public function settle(Rental $rental, User $owner, Carbon $returnedOn, int $damagePoisha = 0, ?string $damageNotes = null): Rental
    {
        $rental = $this->act($rental, $owner, 'settle', function (Rental $r) use ($returnedOn, $damagePoisha, $damageNotes) {
            $sum = $r->settlementFor($returnedOn, $damagePoisha);

            $r->forceFill([
                'status' => RentalStatus::Returned,
                'returned_at' => $returnedOn->isToday() ? now() : $returnedOn->copy()->endOfDay(),
                'late_days' => $sum['late_days'],
                'late_fee' => $sum['late_fee'] / 100,
                'damage_fee' => $sum['damage_fee'] / 100,
                'damage_notes' => $damagePoisha > 0 ? $damageNotes : null,
                'deposit_refund' => $sum['refund'] / 100,
                'settled_at' => now(),
            ])->save();

            $this->wallets->settleRental($r); // F20: owner paid and deposit refunded in this same transaction

            RentalSettled::dispatch($r); // waits for the commit
        });

        $refund = CartSummary::moneyFromDecimal($rental->deposit_refund);
        $kept = CartSummary::poisha($rental->deposit_amount) - CartSummary::poisha($rental->deposit_refund);
        $this->notifications->notify($rental->renter, 'rental', 'Deposit settled',
            $kept === 0
                ? "{$rental->listing->title} is returned. Your full deposit of {$refund} is refunded."
                : "{$rental->listing->title} is returned. ".CartSummary::money($kept)." was kept for fees; {$refund} of your deposit is refunded.",
            route('rentals.show', $rental));

        return $rental;
    }

    private function act(Rental $rental, User $actor, string $ability, callable $change): Rental
    {
        return DB::transaction(function () use ($rental, $actor, $ability, $change) {
            $locked = Rental::query()->lockForUpdate()->findOrFail($rental->id);
            $locked->load('listing');
            if (! Gate::forUser($actor)->allows($ability, $locked)) {
                throw RentalChanged::stale();
            }
            $change($locked);

            return $locked->load('renter');
        });
    }
}
