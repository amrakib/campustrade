<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/** F13: a recurring weekly slot published by a service provider. */
class ServiceSlot extends Model
{
    use HasFactory;

    protected $attributes = ['is_active' => true];

    protected $fillable = ['day_of_week', 'start_time', 'end_time', 'is_active'];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ServiceBooking::class);
    }

    /** F13: "Sunday", "Monday", … for day_of_week 0 to 6. */
    public function dayName(): string
    {
        return Carbon::getDays()[$this->day_of_week];
    }

    /** F13: "10:00 AM – 11:00 AM". */
    public function timeRange(): string
    {
        return Carbon::parse($this->start_time)->format('g:i A').' – '.Carbon::parse($this->end_time)->format('g:i A');
    }

    /** F13: the moment this slot starts on the given calendar day. */
    public function startsAtOn(Carbon $date): Carbon
    {
        return $date->copy()->setTimeFromTimeString($this->start_time);
    }

    /** F13: the moment this slot ends on the given calendar day. */
    public function endsAtOn(Carbon $date): Carbon
    {
        return $date->copy()->setTimeFromTimeString($this->end_time);
    }

    /**
     * F13: a weekly slot repeats, so it has one "occurrence" per week. These are the start
     * moments still ahead of us, from today up to the booking window (config: service_booking_weeks).
     *
     * @return list<Carbon>
     */
    public function upcomingStarts(): array
    {
        $last = today()->addWeeks((int) config('campustrade.service_booking_weeks'));
        $starts = [];

        for ($day = today(); $day->lte($last); $day = $day->copy()->addDay()) {
            if ($day->dayOfWeek === $this->day_of_week && $this->startsAtOn($day)->isFuture()) {
                $starts[] = $this->startsAtOn($day);
            }
        }

        return $starts;
    }
}
