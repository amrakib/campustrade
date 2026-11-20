<?php

namespace Database\Factories;

use App\Models\Listing;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/** @extends Factory<Rental> */
class RentalFactory extends Factory
{
    /** Default: a confirmed 3-day rental starting next week. */
    public function definition(): array
    {
        $start = now()->addWeek()->startOfDay();

        return [
            'listing_id' => Listing::factory()->forRent(),
            'renter_id' => User::factory(),
            'payment_id' => Payment::factory()->forRental()->paid(),
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->addDays(2)->toDateString(),
            'daily_rate' => fn (array $a) => Listing::find($a['listing_id'])->daily_rate,
            'deposit_amount' => fn (array $a) => Listing::find($a['listing_id'])->deposit_amount,
            'rental_amount' => fn (array $a) => round(
                $a['daily_rate'] * Rental::daysBetween(Carbon::parse($a['start_date']), Carbon::parse($a['end_date'])),
                2,
            ),
            'status' => 'confirmed',
        ];
    }

    /** Book an explicit inclusive date range. */
    public function between(string $start, string $end): static
    {
        return $this->state(fn () => ['start_date' => $start, 'end_date' => $end]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => 'cancelled']);
    }

    public function returned(): static
    {
        // Lazy closures: resolved after create() overrides, so dates and amounts are final.
        return $this->state(fn () => [
            'status' => 'returned',
            'picked_up_at' => fn (array $a) => Carbon::parse($a['start_date'])->setTime(10, 0),
            'returned_at' => fn (array $a) => Carbon::parse($a['end_date'])->setTime(17, 0),
            'deposit_refund' => fn (array $a) => $a['deposit_amount'],
            'settled_at' => fn (array $a) => Carbon::parse($a['end_date'])->setTime(18, 0),
        ]);
    }
}
