<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Services\CartSummary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;

/**
 * F11 / F12. Overlapping bookings are rejected by the PostgreSQL exclusion
 * constraint `rentals_no_overlap` (see isOverlapViolation()).
 */
class Rental extends Model
{
    use HasFactory;

    /** SQLSTATE raised by an EXCLUDE constraint violation. */
    public const EXCLUSION_VIOLATION = '23P01';

    /** Mirror the database defaults so new models are consistent before refresh. */
    protected $attributes = [
        'status' => 'pending_payment',
        'late_days' => 0,
        'late_fee' => 0,
        'damage_fee' => 0,
    ];

    protected $fillable = [
        'listing_id', 'payment_id', 'start_date', 'end_date',
        'daily_rate', 'rental_amount', 'deposit_amount',
    ];

    /** period is a generated daterange column. */
    protected $hidden = ['period'];

    protected function casts(): array
    {
        return [
            'status' => RentalStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'daily_rate' => 'decimal:2',
            'rental_amount' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'late_fee' => 'decimal:2',
            'damage_fee' => 'decimal:2',
            'deposit_refund' => 'decimal:2',
            'picked_up_at' => 'datetime',
            'returned_at' => 'datetime',
            'settled_at' => 'datetime',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function renter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'renter_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** The student who owns the item is the listing's seller. */
    public function owner(): User
    {
        return $this->listing->seller;
    }

    public function isRenter(User $user): bool
    {
        return $this->renter_id === $user->id;
    }

    public function isOwner(User $user): bool
    {
        return $this->listing->user_id === $user->id;
    }

    /** F11: a booking is real once its payment went through; unpaid attempts stay out of lists. */
    public function scopeWasPaid(Builder $query): void
    {
        $query->whereHas('payment', fn (Builder $q) => $q->where('status', PaymentStatus::Paid));
    }

    /** F11: what the renter pays up front, in poisha: rent plus the refundable deposit. */
    public function totalDuePoisha(): int
    {
        return CartSummary::poisha($this->rental_amount) + CartSummary::poisha($this->deposit_amount);
    }

    /** F11: rent for a stay, in poisha: daily rate x inclusive days. */
    public static function rentPoisha(string|float $dailyRate, int $days): int
    {
        return CartSummary::poisha($dailyRate) * $days;
    }

    /** Inclusive day count: a rental from the 1st to the 3rd is 3 days. */
    public static function daysBetween(Carbon $start, Carbon $end): int
    {
        return (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1;
    }

    public function days(): int
    {
        return self::daysBetween($this->start_date, $this->end_date);
    }

    /** True when a failed insert/update was rejected by rentals_no_overlap. */
    public static function isOverlapViolation(QueryException $e): bool
    {
        return $e->getCode() === self::EXCLUSION_VIOLATION
            || str_contains($e->getMessage(), 'rentals_no_overlap');
    }
}
