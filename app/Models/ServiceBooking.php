<?php

namespace App\Models;

use App\Enums\ServiceBookingStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    /** F13: no cancelling within the cutoff before the session starts. */
    public function canBeCancelled(): bool
    {
        return $this->status === ServiceBookingStatus::Booked
            && now()->addHours(config('campustrade.service_cancel_cutoff_hours'))->lt($this->starts_at);
    }
}
