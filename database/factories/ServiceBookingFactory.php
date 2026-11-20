<?php

namespace Database\Factories;

use App\Models\ServiceBooking;
use App\Models\ServiceSlot;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/** @extends Factory<ServiceBooking> */
class ServiceBookingFactory extends Factory
{
    /** Default: the slot's next occurrence at least a day away. */
    public function definition(): array
    {
        return [
            'service_slot_id' => ServiceSlot::factory(),
            'student_id' => User::factory(),
            'session_date' => fn (array $a) => self::nextOccurrence(ServiceSlot::find($a['service_slot_id']))->toDateString(),
            'starts_at' => fn (array $a) => Carbon::parse($a['session_date'])
                ->setTimeFromTimeString(ServiceSlot::find($a['service_slot_id'])->start_time),
            'price' => fn (array $a) => ServiceSlot::find($a['service_slot_id'])->listing->price,
            'status' => 'booked',
        ];
    }

    public static function nextOccurrence(ServiceSlot $slot): Carbon
    {
        $date = now()->addDay()->startOfDay();

        while ($date->dayOfWeek !== $slot->day_of_week) {
            $date->addDay();
        }

        return $date;
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => 'cancelled', 'cancelled_at' => now()]);
    }
}
