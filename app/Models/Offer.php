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
     * F9: what this buyer pays for each listing, in poisha: the price of their accepted, unexpired offer,
     * or the listing price if that is lower (the seller may have dropped it since). `offer_id` is set
     * only when the offer's price applies. The cart, checkout and late payments all price through here.
     *
     * @param  iterable<Listing>  $listings
     * @return array<int, array{poisha: int, offer_id: ?int}>
     */
    public static function pricesFor(User $buyer, iterable $listings): array
    {
        $listings = collect($listings);
        $deals = static::query()
            ->where('buyer_id', $buyer->id)
            ->whereIn('listing_id', $listings->pluck('id'))
            ->where('status', OfferStatus::Accepted)
            ->where('expires_at', '>', now())
            ->get()
            ->keyBy('listing_id');

        return $listings->mapWithKeys(function (Listing $listing) use ($deals) {
            $price = CartSummary::poisha($listing->price);
            $deal = $deals->get($listing->id);
            $agreed = $deal ? CartSummary::poisha($deal->agreedAmount()) : null;

            return [$listing->id => $agreed !== null && $agreed < $price
                ? ['poisha' => $agreed, 'offer_id' => $deal->id]
                : ['poisha' => $price, 'offer_id' => null]];
        })->all();
    }

    /** The price both sides agreed on: the counter if the buyer accepted one, else the offer. */
    public function agreedAmount(): string
    {
        return $this->counter_amount ?? $this->amount;
    }
}
