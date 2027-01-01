<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Exceptions\InvalidOrderTransition;
use App\Services\CartSummary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    use HasFactory;

    /** Mirror the database defaults so new models are consistent before refresh. */
    protected $attributes = ['status' => 'pending_payment', 'handover_attempts' => 0];

    /** Status and handover fields change only through transitionTo() and services. */
    protected $fillable = ['number', 'payment_id', 'buyer_id', 'seller_id', 'subtotal', 'commission_amount'];

    /** F10: the buyer's one-time code, stored encrypted (shown to the buyer, never serialised). */
    protected $hidden = ['handover_code'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'handover_code' => 'encrypted',
            'handover_locked_at' => 'datetime',
            'handed_over_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // F8: the first history row records the status the order was created in.
        static::created(function (Order $order) {
            $order->statusHistories()->create([
                'from_status' => null,
                'to_status' => $order->status,
            ]);
        });
    }

    // ---- Relationships ----------------------------------------------------

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function meetup(): HasOne
    {
        return $this->hasOne(Meetup::class);
    }

    /** F18: the buyer's review of this order's seller (at most one). */
    public function review(): MorphOne
    {
        return $this->morphOne(Review::class, 'reviewable');
    }

    // ---- Status rules (F8) ------------------------------------------------

    /**
     * Move the order to $to if the lifecycle allows it, stamp the matching
     * timestamp and record a history row, all in one transaction.
     *
     * @throws InvalidOrderTransition
     */
    public function transitionTo(OrderStatus $to, ?User $by = null, ?string $note = null): void
    {
        $from = $this->status;

        if (! $from->canTransitionTo($to)) {
            throw InvalidOrderTransition::between($from, $to);
        }

        DB::transaction(function () use ($from, $to, $by, $note) {
            $this->status = $to;

            match ($to) {
                OrderStatus::HandedOver => $this->handed_over_at = now(),
                OrderStatus::Completed => $this->completed_at = now(),
                OrderStatus::Cancelled => [$this->cancelled_at, $this->cancellation_reason] = [now(), $note],
                default => null,
            };

            $this->save();

            $this->statusHistories()->create([
                'from_status' => $from,
                'to_status' => $to,
                'changed_by' => $by?->id,
                'note' => $note,
            ]);

            OrderStatusChanged::dispatch($this, $from); // delivered after commit (ShouldDispatchAfterCommit)
        });
    }

    /**
     * F8: the order was paid and placed at some point. Unpaid, expired, failed and replaced
     * checkouts never were, so they are not real orders and stay out of My Orders.
     */
    public function hasBeenPlaced(): bool
    {
        // Every status past placed implies it; only a cancelled order needs its history checked.
        if ($this->status !== OrderStatus::Cancelled) {
            return $this->status !== OrderStatus::PendingPayment;
        }

        return $this->relationLoaded('statusHistories')
            ? $this->statusHistories->contains('to_status', OrderStatus::Placed)
            : $this->statusHistories()->where('to_status', OrderStatus::Placed)->exists();
    }

    public function scopeWasPlaced(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q
            ->whereNotIn('status', [OrderStatus::PendingPayment, OrderStatus::Cancelled])
            ->orWhere(fn (Builder $cancelled) => $cancelled
                ->where('status', OrderStatus::Cancelled)
                ->whereHas('statusHistories', fn (Builder $history) => $history->where('to_status', OrderStatus::Placed))));
    }

    /**
     * F15/F20: what the buyer really paid for this order, in poisha: its share of the payment, so a coupon counts.
     * Rounded down, so the orders of one payment never add up to more than it. Load payment first.
     */
    public function paidPoisha(): int
    {
        $subtotal = CartSummary::poisha($this->payment->subtotal);

        return $subtotal === 0 ? 0 : intdiv(CartSummary::poisha($this->payment->amount) * CartSummary::poisha($this->subtotal), $subtotal);
    }

    public function isHandoverLocked(): bool
    {
        return $this->handover_locked_at !== null;
    }
}
