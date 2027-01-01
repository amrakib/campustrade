<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\ServiceBookingStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;

/** F13: one booking of one slot occurrence; a partial unique index allows one per slot and date. */
class ServiceBooking extends Model
{
    use HasFactory;

    protected $attributes = ['status' => 'booked', 'price' => 0];

    protected $fillable = ['service_slot_id', 'payment_id', 'session_date', 'starts_at', 'price', 'meeting_url'];

    protected function casts(): array
    {
        return [
            'status' => ServiceBookingStatus::class,
            'session_date' => 'date',
            'starts_at' => 'datetime',
            'price' => 'decimal:2',
            'cancelled_at' => 'datetime',
        ];
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(ServiceSlot::class, 'service_slot_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** F18: the student's review of the provider (at most one). */
    public function review(): MorphOne
    {
        return $this->morphOne(Review::class, 'reviewable');
    }

    /** F13: no cancelling within the cutoff before the session starts. */
    public function canBeCancelled(): bool
    {
        return $this->status === ServiceBookingStatus::Booked
            && now()->addHours(config('campustrade.service_cancel_cutoff_hours'))->lt($this->starts_at);
    }

    // ---- F13 helpers -------------------------------------------------------

    /** The student who offers the service (the listing's seller). Load slot.listing.seller first. */
    public function provider(): User
    {
        return $this->slot->listing->seller;
    }

    public function isStudent(User $user): bool
    {
        return $this->student_id === $user->id;
    }

    public function isProvider(User $user): bool
    {
        return $this->slot->listing->user_id === $user->id;
    }

    /**
     * The table has no "waiting for payment" status, so a booking whose payment has not
     * finished yet is simply "booked + payment still initiated". It already holds the slot.
     */
    public function awaitsPayment(): bool
    {
        return $this->status === ServiceBookingStatus::Booked
            && $this->payment?->status === PaymentStatus::Initiated;
    }

    /** A real booking: paid for, or a free service that needed no payment. */
    public function isConfirmed(): bool
    {
        return $this->payment === null || $this->payment->status === PaymentStatus::Paid;
    }

    /** Only real bookings (see isConfirmed()), for the lists. */
    public function scopeConfirmed(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q
            ->whereNull('payment_id')
            ->orWhereHas('payment', fn (Builder $p) => $p->where('status', PaymentStatus::Paid)));
    }

    public function endsAt(): Carbon
    {
        return $this->slot->endsAtOn($this->starts_at);
    }

    /** The video room opens a few minutes early and closes when the slot ends. */
    public function roomIsOpen(): bool
    {
        return $this->status === ServiceBookingStatus::Booked
            && $this->isConfirmed()
            && $this->meeting_url !== null
            && now()->gte($this->starts_at->copy()->subMinutes((int) config('campustrade.service_join_early_minutes')))
            && now()->lt($this->endsAt());
    }

    /** True when PostgreSQL refused a second booking of the same slot and date. */
    public static function isDoubleBooking(QueryException $e): bool
    {
        return str_contains($e->getMessage(), 'service_bookings_one_per_slot_date');
    }
}
