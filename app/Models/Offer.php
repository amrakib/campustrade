<?php

namespace App\Models;

use App\Enums\OfferStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Offer extends Model
{
    use HasFactory;

    /** Mirror the database defaults so new models are consistent before refresh. */
    protected $attributes = ['status' => 'pending'];

    protected $fillable = ['listing_id', 'amount', 'expires_at'];

    protected function casts(): array
    {
        return [
            'status' => OfferStatus::class,
            'amount' => 'decimal:2',
            'counter_amount' => 'decimal:2',
            'expires_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [OfferStatus::Pending, OfferStatus::Countered], true)
            && $this->expires_at->isFuture();
    }

    /** The price both sides agreed on: the counter if the buyer accepted one, else the offer. */
    public function agreedAmount(): string
    {
        return $this->counter_amount ?? $this->amount;
    }
}
