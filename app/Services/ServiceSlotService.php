<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\ServiceSlot;
use Illuminate\Validation\ValidationException;

/** F13: the provider's weekly timetable for one service listing. */
class ServiceSlotService
{
    /**
     * Publish a weekly slot. Two slots of one listing may not share any time on the same weekday,
     * because the provider can only be in one session at a time.
     *
     * @throws ValidationException when the time clashes with another slot
     */
    public function publish(Listing $listing, int $dayOfWeek, string $start, string $end): ServiceSlot
    {
        $sameDay = $listing->serviceSlots()->where('day_of_week', $dayOfWeek)->get();

        // The same slot was removed earlier: switch it back on instead of making a duplicate.
        $retired = $sameDay->first(fn (ServiceSlot $s) => ! $s->is_active
            && substr($s->start_time, 0, 5) === $start && substr($s->end_time, 0, 5) === $end);

        $clash = $sameDay->first(fn (ServiceSlot $s) => $s->isNot($retired)
            && ($s->is_active || substr($s->start_time, 0, 5) === $start)   // (listing, day, start) is unique in the table
            && $start < substr($s->end_time, 0, 5) && $end > substr($s->start_time, 0, 5));
        if ($clash) {
            throw ValidationException::withMessages([
                'start_time' => $clash->is_active
                    ? "That overlaps your {$clash->dayName()} {$clash->timeRange()} slot."
                    : 'You removed a slot that starts at this time while it still had bookings. Pick another start time.',
            ]);
        }

        if ($retired) {
            $retired->update(['is_active' => true]);

            return $retired;
        }

        $slot = new ServiceSlot(['day_of_week' => $dayOfWeek, 'start_time' => $start, 'end_time' => $end]);
        $slot->listing()->associate($listing)->save();

        return $slot;
    }

    /**
     * Take a slot off the timetable. A slot that was ever booked is only switched off, so its
     * bookings keep their history (and sessions already booked still take place). Returns true if it was deleted.
     */
    public function remove(ServiceSlot $slot): bool
    {
        if ($slot->bookings()->exists()) {
            $slot->update(['is_active' => false]);

            return false;
        }

        $slot->delete();

        return true;
    }
}
