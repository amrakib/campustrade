<?php

namespace App\Models;

use App\Enums\OfferStatus;
use App\Services\CartSummary;
use Illuminate\Database\Eloquent\Builder;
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

    /** F9: offers still in play: open (pending, countered) or accepted, and not past their 48 hours. */
    public function scopeLive(Builder $query): void
    {
        $query->whereIn('status', [OfferStatus::Pending, OfferStatus::Countered, OfferStatus::Accepted])
            ->where('expires_at', '>', now());
    }

    /**
     * F9: the buyer's accepted, unexpired offers on these listings, as listing id => [offer, agreed poisha].
     * Callers charge the lower of this and the current price (the seller may have dropped the price since).
     *
     * @param  list<int>  $listingIds
     * @return array<int, array{offer: self, poisha: int}>
     */
    public static function agreedPricesFor(User $buyer, array $listingIds): array
    {
        return static::query()
            ->where('buyer_id', $buyer->id)
            ->whereIn('listing_id', $listingIds)
            ->where('status', OfferStatus::Accepted)
            ->where('expires_at', '>', now())
            ->get()
            ->mapWithKeys(fn (self $offer) => [$offer->listing_id => ['offer' => $offer, 'poisha' => CartSummary::poisha($offer->agreedAmount())]])
            ->all();
    }

    /** The price both sides agreed on: the counter if the buyer accepted one, else the offer. */
    public function agreedAmount(): string
    {
        return $this->counter_amount ?? $this->amount;
    }
}
